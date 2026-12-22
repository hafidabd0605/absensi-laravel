<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CadanganService
{
    public const TABEL = ['tb_jurusan', 'tb_guru', 'tb_kelas', 'tb_siswa', 'users', 'tb_kehadiran', 'general_settings', 'tb_hari_libur', 'tb_kegiatan', 'tb_jadwal_kegiatan', 'tb_presensi_guru', 'tb_presensi_siswa', 'tb_perizinan', 'tb_audit_logs'];

    public static function eksporData(): array
    {
        return DB::transaction(function () {
            $data = [];
            foreach (self::TABEL as $t) {
                $data[$t] = DB::table($t)->orderBy(self::kunciUtama($t))->get()->map(fn ($r) => (array) $r)->all();
            }

            return ['format' => 'absensi-laravel-v2', 'created_at' => now()->toIso8601String(), 'tables' => $data];
        });
    }

    public static function kunciUtama(string $table): string
    {
        return match ($table) {
            'tb_guru' => 'id_guru','tb_kelas' => 'id_kelas','tb_siswa' => 'id_siswa','tb_kehadiran' => 'id_kehadiran','tb_presensi_guru','tb_presensi_siswa' => 'id_presensi','tb_perizinan' => 'id_perizinan', default => 'id'
        };
    }

    public static function pulihkanData(array $backup): void
    {
        if (($backup['format'] ?? '') !== 'absensi-laravel-v2' || array_keys($backup['tables'] ?? []) !== self::TABEL) {
            throw new \InvalidArgumentException('Format backup tidak sesuai struktur presensi per kegiatan. Gunakan backup versi terbaru; data presensi format lama tidak dikonversi.');
        }
        foreach (self::TABEL as $table) {
            if (! is_array($backup['tables'][$table])) {
                throw new \InvalidArgumentException('Isi tabel tidak valid.');
            }
            $columns = Schema::getColumnListing($table);
            foreach ($backup['tables'][$table] as $row) {
                if (! is_array($row) || array_diff(array_keys($row), $columns)) {
                    throw new \InvalidArgumentException("Kolom $table tidak sesuai.");
                }
            }
        }
        if (count($backup['tables']['general_settings']) !== 1 || count($backup['tables']['tb_kehadiran']) !== 4) {
            throw new \InvalidArgumentException('Data master tidak lengkap.');
        }
        $hasAdmin = false;
        foreach ($backup['tables']['users'] as $user) {
            $roles = json_decode($user['roles'] ?? '[]', true);
            if (! is_array($roles) || array_diff($roles, array_keys(config('permissions')))) {
                throw new \InvalidArgumentException('Peran akun tidak valid.');
            } if (($user['active'] ?? false) && in_array('superadmin', $roles)) {
                $hasAdmin = true;
            }
        }
        if (! $hasAdmin) {
            throw new \InvalidArgumentException('CadanganService harus berisi superadmin aktif.');
        }
        // Reverse delete / forward insert preserves foreign keys; never disable constraints.
        DB::transaction(function () use ($backup) {
            foreach (array_reverse(self::TABEL) as $t) {
                DB::table($t)->delete();
            }
            foreach (self::TABEL as $t) {
                foreach (array_chunk($backup['tables'][$t], 200) as $rows) {
                    DB::table($t)->insert($rows);
                }
            }
        });
    }

    public function buatCadanganDatabase(): string
    {
        AuditService::catat('backup', 'database');

        return json_encode(self::eksporData(), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    }

    public function pulihkanDatabase(string $lokasi): void
    {
        try {
            $data = json_decode(file_get_contents($lokasi), true, 512, JSON_THROW_ON_ERROR);
            self::pulihkanData($data);
        } catch (\Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['file' => 'Restore dibatalkan; file tidak valid atau relasi data tidak konsisten.']);
        }
        AuditService::catat('restore', 'database');
    }

    public function buatCadanganFoto(): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'photos-');
        $z = new \ZipArchive;
        $z->open($tmp, \ZipArchive::OVERWRITE);
        foreach (['local' => 'perizinan', 'public' => 'logos'] as $disk => $dir) {
            foreach (Storage::disk($disk)->allFiles($dir) as $file) {
                if (preg_match('/\.(png|jpe?g)$/i', $file)) {
                    $z->addFile(Storage::disk($disk)->path($file), $disk.'/'.$file);
                }
            }
        }
        if (! $z->numFiles) {
            $z->addFromString('README.txt', 'Belum ada foto.');
        } $z->close();
        AuditService::catat('backup', 'photos');

        return $tmp;
    }

    public function pulihkanFoto(string $lokasi): void
    {
        $z = new \ZipArchive;
        abort_unless($z->open($lokasi) === true, 422, 'ZIP tidak valid.');
        $staged = [];
        $total = 0;
        try {
            abort_if($z->numFiles > 10000, 422, 'Terlalu banyak file.');
            for ($i = 0; $i < $z->numFiles; $i++) {
                $s = $z->statIndex($i);
                $name = $s['name'];
                if ($name === 'README.txt') {
                    continue;
                }
                abort_unless(preg_match('#^(local/perizinan|public/logos)/[a-zA-Z0-9_-]+\.(png|jpe?g)$#i', $name), 422, 'Path atau jenis file tidak diizinkan.');
                $total += $s['size'];
                abort_if($s['size'] > 2097152 || $total > 104857600, 422, 'Ukuran foto terlalu besar.');
                $bytes = $z->getFromIndex($i);
                $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
                abort_unless(in_array($mime, ['image/png', 'image/jpeg']), 422, 'Isi foto tidak valid.');
                [$disk,$path] = explode('/', $name, 2);
                $staged[] = [$disk, $path, $bytes];
            }
        } finally {
            $z->close();
        }
        foreach ($staged as [$disk,$path,$bytes]) {
            Storage::disk($disk)->put($path, $bytes);
        }
        AuditService::catat('restore', 'photos');

    }
}

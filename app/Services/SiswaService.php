<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SiswaService
{
    public const KOLOM = ['nis' => 'NIS', 'nama_siswa' => 'Nama siswa', 'id_kelas' => 'Kelas', 'jenis_kelamin' => 'Jenis kelamin', 'no_hp' => 'WhatsApp orang tua', 'rfid_code' => 'RFID'];
    public const KOLOM_CSV = [
        'nis' => 'NIS',
        'nama_siswa' => 'Nama siswa',
        'kelas' => 'Kelas',
        'jenis_kelamin' => 'Jenis kelamin (L/P)',
        'no_hp' => 'WhatsApp orang tua',
        'rfid_code' => 'RFID',
    ];

    // Whitelist query: hanya kolom di sini yang boleh masuk WHERE / ORDER BY
    private const SEARCHABLE = ['nis', 'nama_siswa', 'id_kelas', 'jenis_kelamin', 'no_hp', 'rfid_code'];
    private const FILTERABLE = ['id_kelas', 'jenis_kelamin'];
    private const SORTABLE   = ['id_siswa', 'nis', 'nama_siswa', 'id_kelas', 'jenis_kelamin'];

    public function __construct(private PilihanDataService $pilihan) {}

    /**
     * @param array $params hasil validasi controller: q, id_kelas, jenis_kelamin, sort, dir
     */
    public function daftarSiswa(array $params = []): array
    {
        $query = DB::table('tb_siswa');

        // search
        if (filled($cari = $params['q'] ?? null)) {
            $query->where(function ($q) use ($cari) {
                foreach (self::SEARCHABLE as $kolom) {
                    $q->orWhere($kolom, 'like', '%' . $cari . '%');
                }
            });
        }

        // filter (exact match)
        foreach (self::FILTERABLE as $kolom) {
            if (filled($params[$kolom] ?? null)) {
                $query->where($kolom, $params[$kolom]);
            }
        }

        // sort: whitelist, jangan pernah pakai input mentah untuk orderBy
        $sort = in_array($params['sort'] ?? null, self::SORTABLE, true) ? $params['sort'] : 'id_siswa';
        $dir  = ($params['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sort, $dir);
        if ($sort !== 'id_siswa') {
            $query->orderByDesc('id_siswa'); // tie-breaker supaya paginasi stabil
        }

        return ['rows' => $query->paginate(25)->withQueryString()];
    }

    public function formulirSiswa(?int $id = null): array
    {
        return $this->dataTampilan() + ['row' => $id ? DB::table('tb_siswa')->where('id_siswa', $id)->firstOrFail() : null];
    }

    // public: dipakai controller untuk membangun TableBuilder
    public function dataTampilan(): array
    {
        return [
            'jenisData' => 'siswa',
            'konfigurasi' => ['key' => 'id_siswa', 'title' => 'Data Siswa', 'fields' => self::KOLOM],
            'options' => $this->pilihan->daftarPilihan()
        ];
    }

    public function simpanSiswa(array $data, ?int $id = null, ?int $idPengguna = null): void
    {
        DB::transaction(function () use ($data, $id) {
            $lama = $id ? (array) DB::table('tb_siswa')->where('id_siswa', $id)->firstOrFail() : null;
            if (! empty($data['rfid_code']) && (DB::table('tb_guru')->where('rfid_code', $data['rfid_code'])->orWhere('unique_code', $data['rfid_code'])->exists() || DB::table('tb_siswa')->where('unique_code', $data['rfid_code'])->exists())) {
                throw ValidationException::withMessages(['rfid_code' => 'Kode RFID sudah digunakan.']);
            }
            if (! $id) {
                $data['unique_code'] = (string) Str::uuid();
            }
            if ($id) {
                DB::table('tb_siswa')->where('id_siswa', $id)->update($data);
            } else {
                $id = DB::table('tb_siswa')->insertGetId($data, 'id_siswa');
            }
            AuditService::catat($lama ? 'update' : 'create', 'tb_siswa', $id, $lama, $data);
        });
    }

    public function hapusSiswa(int $id, ?int $idPengguna = null): void
    {
        try {
            DB::transaction(function () use ($id) {
                $lama = (array) DB::table('tb_siswa')->where('id_siswa', $id)->firstOrFail();
                DB::table('tb_siswa')->where('id_siswa', $id)->delete();
                AuditService::catat('delete', 'tb_siswa', $id, $lama);
            });
        } catch (QueryException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23503'])) {
                throw ValidationException::withMessages(['data' => 'Data masih digunakan oleh kelas, presensi, atau izin.']);
            }
            throw $e;
        }
    }

    public function hapusSiswaTerpilih(array $ids): void
    {
        try {
            DB::transaction(function () use ($ids) {
                foreach ($ids as $id) {
                    $this->hapusSiswa($id);
                }
            });
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['ids' => 'Penghapusan dibatalkan: salah satu siswa memiliki presensi atau izin.']);
        }
    }
}

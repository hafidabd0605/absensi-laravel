<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ImportDataLamaService
{
    public function importDataLama(bool $simulasi = false, ?string $folderFoto = null): array
    {
        $source = DB::connection('legacy');
        if (DB::table('users')->exists() || DB::table('tb_siswa')->exists() || DB::table('tb_guru')->exists() || DB::table('tb_kelas')->exists() || DB::table('tb_jurusan')->exists()) {
            throw new \RuntimeException('Gunakan database target baru: migrate, lalu import sebelum membuat akun.');
        }
        $files = [];
        $peringatan = [];
        $counts = [];
        DB::beginTransaction();
        try {
            foreach (['tb_jurusan', 'tb_guru', 'tb_kelas', 'tb_siswa', 'users', 'auth_identities', 'auth_groups_users'] as $required) {
                if (! $source->getSchemaBuilder()->hasTable($required)) {
                    throw new \RuntimeException("Tabel sumber wajib $required tidak ditemukan.");
                }
            }
            // Master dan akun tetap diimpor; presensi lama sengaja tidak dipindahkan.
            foreach (CadanganService::TABEL as $table) {
                if (in_array($table, ['tb_presensi_siswa', 'tb_presensi_guru', 'tb_kegiatan', 'tb_jadwal_kegiatan'], true)) {
                    $peringatan[] = "Tabel $table dilewati; presensi dimulai kosong dan pengaturan kegiatan memakai target.";

                    continue;
                }
                if ($table === 'users') {
                    foreach ($source->table('users')->get() as $u) {

                        $identity = $source->table('auth_identities')->where('user_id', $u->id)->where('type', 'email_password')->first();
                        if (! $identity || ! $identity->secret2 || empty($u->username)) {
                            throw new \RuntimeException("Akun ID $u->id tidak memiliki identity email_password/username; perbaiki sumber dahulu.");
                        }
                        $roles = $source->table('auth_groups_users')->where('user_id', $u->id)->pluck('group')->all();
                        if (array_diff($roles, array_keys(config('permissions')))) {
                            throw new \RuntimeException("Role akun ID $u->id tidak dikenal.");
                        }
                        if (! empty($u->id_guru) && ! in_array('guru', $roles)) {
                            $roles[] = 'guru';
                        }
                        DB::table('users')->insert(['id' => $u->id, 'name' => $u->username, 'username' => $u->username, 'email' => $identity->secret, 'password' => $identity->secret2, 'roles' => json_encode($roles), 'active' => empty($u->deleted_at) && ($u->active ?? false), 'id_guru' => $u->id_guru ?? null, 'created_at' => $u->created_at ?? now(), 'updated_at' => now()]);
                    }
                    $counts[$table] = DB::table($table)->count();

                    continue;
                }
                if (! $source->getSchemaBuilder()->hasTable($table)) {
                    $peringatan[] = "Tabel opsional $table tidak ditemukan; gunakan default.";

                    continue;
                }
                $columns = Schema::getColumnListing($table);
                $key = CadanganService::kunciUtama($table);
                $source->table($table)->orderBy($key)->chunk(200, function ($rows) use ($table, $columns, $key, &$files, $folderFoto) {
                    foreach ($rows as $record) {
                        $row = array_intersect_key((array) $record, array_flip($columns));
                        if (isset($row['rfid_code']) && trim($row['rfid_code']) === '') {
                            $row['rfid_code'] = null;
                        }
                        if ($table === 'general_settings') {
                            if (empty($row['jam_masuk_limit'])) {
                                $row['jam_masuk_limit'] = '07:00:00';
                            } if (empty($row['jam_pulang_standard'])) {
                                $row['jam_pulang_standard'] = '15:00:00';
                            } if (empty($row['hari_kerja'])) {
                                $row['hari_kerja'] = '1,2,3,4,5';
                            }
                        }
                        if ($table === 'tb_perizinan' && ! empty($row['bukti'])) {
                            $name = basename($row['bukti']);
                            $row['bukti'] = 'perizinan/'.$name;
                            if ($folderFoto) {
                                $files[] = ['local', $row['bukti'], rtrim($folderFoto, '/').'/perizinan/'.$name];
                            }
                        }
                        if ($table === 'general_settings' && ! empty($row['logo'])) {
                            $name = basename($row['logo']);
                            $row['logo'] = 'logos/'.$name;
                            if ($folderFoto) {
                                $files[] = ['public', $row['logo'], rtrim($folderFoto, '/').'/logo/'.$name];
                            }
                        }
                        DB::table($table)->updateOrInsert([$key => $row[$key]], $row);
                    }
                });
                $counts[$table] = DB::table($table)->count();
            }
            // Cross-table RFID ambiguity must not change which person a card identifies.
            foreach (DB::table('tb_siswa')->get(['unique_code', 'rfid_code']) as $s) {
                $codes = array_filter([$s->unique_code, $s->rfid_code]);
                if (DB::table('tb_guru')->whereIn('unique_code', $codes)->orWhereIn('rfid_code', $codes)->exists()) {
                    throw new \RuntimeException('Kode QR/RFID bentrok antara siswa dan guru.');
                }
            }
            foreach ($files as [$disk,$path,$sourcePath]) {
                if (! is_file($sourcePath)) {
                    throw new \RuntimeException("Foto tidak ditemukan: $sourcePath");
                }
            }

            if ($simulasi) {
                DB::rollBack();

                return ['jumlah' => $counts, 'peringatan' => $peringatan, 'simulasi' => true];
            }
            foreach ($files as [$disk,$path,$sourcePath]) {
                $stream = fopen($sourcePath, 'rb');
                Storage::disk($disk)->put($path, $stream);
                fclose($stream);
            }
            DB::commit();

            if (! $folderFoto) {
                $peringatan[] = 'Foto/bukti belum disalin. Gunakan --photos pada impor baru atau salin manual sesuai README.';
            }

            return ['jumlah' => $counts, 'peringatan' => $peringatan, 'simulasi' => false];
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}

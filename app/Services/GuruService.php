<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GuruService
{
    public const KOLOM = ['nuptk' => 'NUPTK / NIP', 'nama_guru' => 'Nama guru', 'jenis_kelamin' => 'Jenis kelamin', 'alamat' => 'Alamat', 'no_hp' => 'WhatsApp', 'rfid_code' => 'RFID'];

    public function __construct(private PilihanDataService $pilihan) {}

    public function daftarGuru(?string $cari = null): array
    {
        $query = DB::table('tb_guru');
        if ($cari) {
            $query->where(function ($query) use ($cari) {
                $query->orWhere('nuptk', 'like', '%'.$cari.'%');
                $query->orWhere('nama_guru', 'like', '%'.$cari.'%');
                $query->orWhere('jenis_kelamin', 'like', '%'.$cari.'%');
                $query->orWhere('alamat', 'like', '%'.$cari.'%');
                $query->orWhere('no_hp', 'like', '%'.$cari.'%');
                $query->orWhere('rfid_code', 'like', '%'.$cari.'%');
            });
        }

        return $this->dataTampilan() + ['rows' => $query->orderByDesc('id_guru')->paginate(25)->withQueryString()];
    }

    public function formulirGuru(?int $id = null): array
    {
        return $this->dataTampilan() + ['row' => $id ? DB::table('tb_guru')->where('id_guru', $id)->firstOrFail() : null];
    }

    private function dataTampilan(): array
    {
        return ['jenisData' => 'guru', 'konfigurasi' => ['key' => 'id_guru', 'title' => 'Data Guru', 'fields' => self::KOLOM], 'options' => $this->pilihan->daftarPilihan()];
    }

    public function simpanGuru(array $data, ?int $id = null, ?int $idPengguna = null): void
    {
        DB::transaction(function () use ($data, $id) {
            $lama = $id ? (array) DB::table('tb_guru')->where('id_guru', $id)->firstOrFail() : null;
            if (! empty($data['rfid_code']) && (DB::table('tb_siswa')->where('rfid_code', $data['rfid_code'])->orWhere('unique_code', $data['rfid_code'])->exists() || DB::table('tb_guru')->where('unique_code', $data['rfid_code'])->exists())) {
                throw ValidationException::withMessages(['rfid_code' => 'Kode RFID sudah digunakan.']);
            }
            if (! $id) {
                $data['unique_code'] = (string) Str::uuid();
            }
            if ($id) {
                DB::table('tb_guru')->where('id_guru', $id)->update($data);
            } else {
                $id = DB::table('tb_guru')->insertGetId($data, 'id_guru');
            }
            AuditService::catat($lama ? 'update' : 'create', 'tb_guru', $id, $lama, $data);
        });
    }

    public function hapusGuru(int $id, ?int $idPengguna = null): void
    {
        try {
            DB::transaction(function () use ($id) {
                $lama = (array) DB::table('tb_guru')->where('id_guru', $id)->firstOrFail();
                DB::table('tb_guru')->where('id_guru', $id)->delete();
                AuditService::catat('delete', 'tb_guru', $id, $lama);
            });
        } catch (QueryException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23503'])) {
                throw ValidationException::withMessages(['data' => 'Data masih digunakan oleh kelas, presensi, atau izin.']);
            }
            throw $e;
        }
    }
}

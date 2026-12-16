<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KelasService
{
    public const KOLOM = ['tingkat' => 'Tingkat', 'id_jurusan' => 'Jurusan', 'index_kelas' => 'Nomor kelas', 'id_wali_kelas' => 'Wali kelas'];

    public function __construct(private PilihanDataService $pilihan) {}

    public function daftarKelas(?string $cari = null): array
    {
        $query = DB::table('tb_kelas');
        $query->whereNull('deleted_at');
        if ($cari) {
            $query->where(function ($query) use ($cari) {
                $query->orWhere('tingkat', 'like', '%'.$cari.'%');
                $query->orWhere('id_jurusan', 'like', '%'.$cari.'%');
                $query->orWhere('index_kelas', 'like', '%'.$cari.'%');
                $query->orWhere('id_wali_kelas', 'like', '%'.$cari.'%');
            });
        }

        return $this->dataTampilan() + ['rows' => $query->orderByDesc('id_kelas')->paginate(25)->withQueryString()];
    }

    public function formulirKelas(?int $id = null): array
    {
        return $this->dataTampilan() + ['row' => $id ? DB::table('tb_kelas')->where('id_kelas', $id)->firstOrFail() : null];
    }

    private function dataTampilan(): array
    {
        return ['jenisData' => 'kelas', 'konfigurasi' => ['key' => 'id_kelas', 'title' => 'Kelas', 'fields' => self::KOLOM], 'options' => $this->pilihan->daftarPilihan()];
    }

    public function simpanKelas(array $data, ?int $id = null, ?int $idPengguna = null): void
    {
        DB::transaction(function () use ($data, $id) {
            $lama = $id ? (array) DB::table('tb_kelas')->where('id_kelas', $id)->firstOrFail() : null;
            $data['updated_at'] = now();
            if (! $id) {
                $data['created_at'] = now();
            }
            if ($id) {
                DB::table('tb_kelas')->where('id_kelas', $id)->update($data);
            } else {
                $id = DB::table('tb_kelas')->insertGetId($data, 'id_kelas');
            }
            AuditService::catat($lama ? 'update' : 'create', 'tb_kelas', $id, $lama, $data);
        });
    }

    public function hapusKelas(int $id, ?int $idPengguna = null): void
    {
        try {
            DB::transaction(function () use ($id) {
                $lama = (array) DB::table('tb_kelas')->where('id_kelas', $id)->firstOrFail();
                DB::table('tb_kelas')->where('id_kelas', $id)->delete();
                AuditService::catat('delete', 'tb_kelas', $id, $lama);
            });
        } catch (QueryException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23503'])) {
                throw ValidationException::withMessages(['data' => 'Data masih digunakan oleh kelas, presensi, atau izin.']);
            }
            throw $e;
        }
    }
}

<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JurusanService
{
    public const KOLOM = ['jurusan' => 'Nama jurusan'];

    public function __construct(private PilihanDataService $pilihan) {}

    public function daftarJurusan(?string $cari = null): array
    {
        $query = DB::table('tb_jurusan');
        $query->whereNull('deleted_at');
        if ($cari) {
            $query->where(function ($query) use ($cari) {
                $query->orWhere('jurusan', 'like', '%'.$cari.'%');
            });
        }

        return $this->dataTampilan() + ['rows' => $query->orderByDesc('id')->paginate(25)->withQueryString()];
    }

    public function formulirJurusan(?int $id = null): array
    {
        return $this->dataTampilan() + ['row' => $id ? DB::table('tb_jurusan')->where('id', $id)->firstOrFail() : null];
    }

    private function dataTampilan(): array
    {
        return ['jenisData' => 'jurusan', 'konfigurasi' => ['key' => 'id', 'title' => 'Jurusan', 'fields' => self::KOLOM], 'options' => $this->pilihan->daftarPilihan()];
    }

    public function simpanJurusan(array $data, ?int $id = null, ?int $idPengguna = null): void
    {
        DB::transaction(function () use ($data, $id) {
            $lama = $id ? (array) DB::table('tb_jurusan')->where('id', $id)->firstOrFail() : null;
            $data['updated_at'] = now();
            if (! $id) {
                $data['created_at'] = now();
            }
            if ($id) {
                DB::table('tb_jurusan')->where('id', $id)->update($data);
            } else {
                $id = DB::table('tb_jurusan')->insertGetId($data, 'id');
            }
            AuditService::catat($lama ? 'update' : 'create', 'tb_jurusan', $id, $lama, $data);
        });
    }

    public function hapusJurusan(int $id, ?int $idPengguna = null): void
    {
        try {
            DB::transaction(function () use ($id) {
                $lama = (array) DB::table('tb_jurusan')->where('id', $id)->firstOrFail();
                DB::table('tb_jurusan')->where('id', $id)->delete();
                AuditService::catat('delete', 'tb_jurusan', $id, $lama);
            });
        } catch (QueryException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23503'])) {
                throw ValidationException::withMessages(['data' => 'Data masih digunakan oleh kelas, presensi, atau izin.']);
            }
            throw $e;
        }
    }
}

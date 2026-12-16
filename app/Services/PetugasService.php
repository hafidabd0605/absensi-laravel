<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PetugasService
{
    public const KOLOM = ['name' => 'Nama', 'username' => 'Username', 'email' => 'Email', 'password' => 'Password baru', 'roles' => 'Peran', 'active' => 'Aktif', 'id_guru' => 'Profil guru'];

    public function __construct(private PilihanDataService $pilihan) {}

    public function daftarPetugas(?string $cari = null): array
    {
        $query = DB::table('users');
        if ($cari) {
            $query->where(function ($query) use ($cari) {
                $query->orWhere('name', 'like', '%'.$cari.'%');
                $query->orWhere('username', 'like', '%'.$cari.'%');
                $query->orWhere('email', 'like', '%'.$cari.'%');
                $query->orWhere('active', 'like', '%'.$cari.'%');
                $query->orWhere('id_guru', 'like', '%'.$cari.'%');
            });
        }

        return $this->dataTampilan() + ['rows' => $query->orderByDesc('id')->paginate(25)->withQueryString()];
    }

    public function formulirPetugas(?int $id = null): array
    {
        return $this->dataTampilan() + ['row' => $id ? DB::table('users')->where('id', $id)->firstOrFail() : null];
    }

    private function dataTampilan(): array
    {
        return ['jenisData' => 'petugas', 'konfigurasi' => ['key' => 'id', 'title' => 'Akun Petugas', 'fields' => self::KOLOM], 'options' => $this->pilihan->daftarPilihan()];
    }

    public function simpanPetugas(array $data, ?int $id = null, ?int $idPengguna = null): void
    {
        DB::transaction(function () use ($data, $id, $idPengguna) {
            $lama = $id ? (array) DB::table('users')->where('id', $id)->firstOrFail() : null;
            if (in_array('guru', $data['roles']) && empty($data['id_guru'])) {
                throw ValidationException::withMessages(['id_guru' => 'Peran guru memerlukan profil guru.']);
            }
            if ($id === $idPengguna && (! $data['active'] || ! in_array('superadmin', $data['roles']))) {
                throw ValidationException::withMessages(['roles' => 'Tidak dapat menghapus akses superadmin akun sendiri.']);
            }
            if (! empty($data['id_guru']) && ! in_array('guru', $data['roles'])) {
                $data['roles'][] = 'guru';
            }
            if (empty($data['password'])) {
                unset($data['password']);
            } else {
                $data['password'] = Hash::make($data['password']);
            }
            $data['roles'] = json_encode($data['roles']);
            $data['updated_at'] = now();
            if (! $id) {
                $data['created_at'] = now();
            }
            if ($id) {
                DB::table('users')->where('id', $id)->update($data);
            } else {
                $id = DB::table('users')->insertGetId($data, 'id');
            }
            AuditService::catat($lama ? 'update' : 'create', 'users', $id, $lama, $data);
        });
    }

    public function hapusPetugas(int $id, ?int $idPengguna = null): void
    {
        abort_if($id === $idPengguna, 422, 'Akun sendiri tidak dapat dihapus.');
        try {
            DB::transaction(function () use ($id) {
                $lama = (array) DB::table('users')->where('id', $id)->firstOrFail();
                DB::table('users')->where('id', $id)->delete();
                AuditService::catat('delete', 'users', $id, $lama);
            });
        } catch (QueryException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23503'])) {
                throw ValidationException::withMessages(['data' => 'Data masih digunakan oleh kelas, presensi, atau izin.']);
            }
            throw $e;
        }
    }
}

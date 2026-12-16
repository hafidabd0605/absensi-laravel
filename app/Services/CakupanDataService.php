<?php

namespace App\Services;

use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;

class CakupanDataService
{
    public static function daftarOrang(string $type, Pengguna $user)
    {
        abort_unless(in_array($type, ['siswa', 'guru']), 404);
        $query = DB::table("tb_$type");
        if (! AksesService::adminSekolah($user)) {
            abort_unless(AksesService::boleh($user, 'teacher.access') && $user->id_guru, 403);
            if ($type === 'guru') {
                $query->where('id_guru', $user->id_guru);
            } else {
                $query->whereIn('id_kelas', DB::table('tb_kelas')->where('id_wali_kelas', $user->id_guru)->whereNull('deleted_at')->select('id_kelas'));
            }
        }

        return $query;
    }

    public static function ambilOrang(string $type, int $id, Pengguna $user)
    {
        return self::daftarOrang($type, $user)->where("id_$type", $id)->firstOrFail();
    }
}

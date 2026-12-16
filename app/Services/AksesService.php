<?php

namespace App\Services;

use App\Models\Pengguna;

class AksesService
{
    public static function boleh(?Pengguna $pengguna, string $izin): bool
    {
        if (! $pengguna || ! $pengguna->active) {
            return false;
        }
        foreach ($pengguna->roles ?? [] as $peran) {
            $daftar = config("permissions.$peran", []);
            if (in_array('*', $daftar) || in_array($izin, $daftar)) {
                return true;
            }
        }

        return false;
    }

    public static function adminSekolah(Pengguna $pengguna): bool
    {
        return self::boleh($pengguna, 'dashboard.view-admin');
    }
}

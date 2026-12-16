<?php

namespace App\Services;

use App\Models\Pengguna;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AutentikasiService
{
    public function masuk(array $data, bool $ingat, Session $sesi): void
    {
        if (! Auth::attempt($data + ['active' => true], $ingat)) {
            throw ValidationException::withMessages(['username' => 'Username atau password salah.']);
        }
        $sesi->regenerate();
    }

    public function keluar(Session $sesi): void
    {
        Auth::logout();
        $sesi->invalidate();
        $sesi->regenerateToken();
    }

    public function tujuanBeranda(Pengguna $pengguna): string
    {
        if (AksesService::adminSekolah($pengguna)) {
            return '/admin';
        }
        if (AksesService::boleh($pengguna, 'teacher.access')) {
            return '/teacher';
        }
        abort_unless(AksesService::boleh($pengguna, 'scan'), 403);

        return '/scan';
    }
}

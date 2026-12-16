<?php

namespace App\Http\Controllers;

use App\Services\AutentikasiService;
use Illuminate\Http\Request;

class AutentikasiController extends Controller
{
    public function __construct(private AutentikasiService $service) {}

    public function formulirMasuk()
    {
        return view('autentikasi.masuk');
    }

    public function masuk(Request $request)
    {
        $data = $request->validate(['username' => 'required|string', 'password' => 'required|string']);
        $this->service->masuk($data, $request->boolean('remember'), $request->session());

        return redirect()->intended('/');
    }

    public function keluar(Request $request)
    {
        $this->service->keluar($request->session());

        return redirect('/login');
    }

    public function beranda(Request $request)
    {
        return redirect($this->service->tujuanBeranda($request->user()));
    }
}

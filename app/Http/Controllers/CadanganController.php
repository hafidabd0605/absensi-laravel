<?php

namespace App\Http\Controllers;

use App\Services\AutentikasiService;
use App\Services\CadanganService;
use Illuminate\Http\Request;

class CadanganController extends Controller
{
    public function __construct(private CadanganService $service, private AutentikasiService $autentikasi) {}

    public function halamanCadangan()
    {
        return view('cadangan');
    }

    public function unduhCadanganDatabase()
    {
        return response($this->service->buatCadanganDatabase(), 200, ['Content-Type' => 'application/json', 'Content-Disposition' => 'attachment; filename="absensi-'.now()->format('Ymd-His').'.json"']);
    }

    public function pulihkanDatabase(Request $request)
    {
        $request->validate(['password' => 'required|current_password', 'confirmation' => 'required|in:RESTORE', 'file' => 'required|file|max:51200']);
        $this->service->pulihkanDatabase($request->file('file')->getRealPath());
        $this->autentikasi->keluar($request->session());

        return redirect('/login')->with('success', 'Restore selesai. Masuk menggunakan akun dari backup.');
    }

    public function unduhCadanganFoto()
    {
        return response()->download($this->service->buatCadanganFoto(), 'foto-'.now()->format('Ymd-His').'.zip')->deleteFileAfterSend(true);
    }

    public function pulihkanFoto(Request $request)
    {
        $request->validate(['password' => 'required|current_password', 'file' => 'required|file|mimes:zip|max:51200']);
        $this->service->pulihkanFoto($request->file('file')->getRealPath());

        return back()->with('success', 'Foto dipulihkan.');
    }
}

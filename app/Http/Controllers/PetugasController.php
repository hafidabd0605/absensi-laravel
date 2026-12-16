<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Validasi\ValidasiData;
use App\Services\PetugasService;
use Illuminate\Http\Request;

class PetugasController extends Controller
{
    use ValidasiData;

    public function __construct(private PetugasService $service) {}

    public function daftarPetugas(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:255']);

        return view('data.daftar', $this->service->daftarPetugas($data['q'] ?? null));
    }

    public function tambahPetugas()
    {
        return view('data.formulir', $this->service->formulirPetugas());
    }

    public function editPetugas(int $id)
    {
        return view('data.formulir', $this->service->formulirPetugas($id));
    }

    public function simpanPetugas(Request $request)
    {
        $data = $request->validate($this->aturanPetugas(null, $request->all()));
        $this->service->simpanPetugas($data, null, $request->user()->id);

        return redirect('/admin/petugas')->with('success', 'Data tersimpan.');
    }

    public function ubahPetugas(Request $request, int $id)
    {
        $data = $request->validate($this->aturanPetugas($id, $request->all()));
        $this->service->simpanPetugas($data, $id, $request->user()->id);

        return redirect('/admin/petugas')->with('success', 'Data tersimpan.');
    }

    public function hapusPetugas(Request $request, int $id)
    {
        $this->service->hapusPetugas($id, $request->user()->id);

        return back()->with('success', 'Data dihapus.');
    }
}

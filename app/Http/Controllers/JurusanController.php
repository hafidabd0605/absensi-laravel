<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Validasi\ValidasiData;
use App\Services\JurusanService;
use Illuminate\Http\Request;

class JurusanController extends Controller
{
    use ValidasiData;

    public function __construct(private JurusanService $service) {}

    public function daftarJurusan(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:255']);

        return view('data.daftar', $this->service->daftarJurusan($data['q'] ?? null));
    }

    public function tambahJurusan()
    {
        return view('data.formulir', $this->service->formulirJurusan());
    }

    public function editJurusan(int $id)
    {
        return view('data.formulir', $this->service->formulirJurusan($id));
    }

    public function simpanJurusan(Request $request)
    {
        $data = $request->validate($this->aturanJurusan(null, $request->all()));
        $this->service->simpanJurusan($data, null, $request->user()->id);

        return redirect('/admin/jurusan')->with('success', 'Data tersimpan.');
    }

    public function ubahJurusan(Request $request, int $id)
    {
        $data = $request->validate($this->aturanJurusan($id, $request->all()));
        $this->service->simpanJurusan($data, $id, $request->user()->id);

        return redirect('/admin/jurusan')->with('success', 'Data tersimpan.');
    }

    public function hapusJurusan(Request $request, int $id)
    {
        $this->service->hapusJurusan($id, $request->user()->id);

        return back()->with('success', 'Data dihapus.');
    }
}

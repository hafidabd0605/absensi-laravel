<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Validasi\ValidasiData;
use App\Services\KelasService;
use Illuminate\Http\Request;

class KelasController extends Controller
{
    use ValidasiData;

    public function __construct(private KelasService $service) {}

    public function daftarKelas(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:255']);

        return view('data.daftar', $this->service->daftarKelas($data['q'] ?? null));
    }

    public function tambahKelas()
    {
        return view('data.formulir', $this->service->formulirKelas());
    }

    public function editKelas(int $id)
    {
        return view('data.formulir', $this->service->formulirKelas($id));
    }

    public function simpanKelas(Request $request)
    {
        $data = $request->validate($this->aturanKelas(null, $request->all()));
        $this->service->simpanKelas($data, null, $request->user()->id);

        return redirect('/admin/kelas')->with('success', 'Data tersimpan.');
    }

    public function ubahKelas(Request $request, int $id)
    {
        $data = $request->validate($this->aturanKelas($id, $request->all()));
        $this->service->simpanKelas($data, $id, $request->user()->id);

        return redirect('/admin/kelas')->with('success', 'Data tersimpan.');
    }

    public function hapusKelas(Request $request, int $id)
    {
        $this->service->hapusKelas($id, $request->user()->id);

        return back()->with('success', 'Data dihapus.');
    }
}

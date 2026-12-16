<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Validasi\ValidasiData;
use App\Services\GuruService;
use Illuminate\Http\Request;

class GuruController extends Controller
{
    use ValidasiData;

    public function __construct(private GuruService $service) {}

    public function daftarGuru(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:255']);

        return view('data.daftar', $this->service->daftarGuru($data['q'] ?? null));
    }

    public function tambahGuru()
    {
        return view('data.formulir', $this->service->formulirGuru());
    }

    public function editGuru(int $id)
    {
        return view('data.formulir', $this->service->formulirGuru($id));
    }

    public function simpanGuru(Request $request)
    {
        $data = $request->validate($this->aturanGuru(null, $request->all()));
        $this->service->simpanGuru($data, null, $request->user()->id);

        return redirect('/admin/guru')->with('success', 'Data tersimpan.');
    }

    public function ubahGuru(Request $request, int $id)
    {
        $data = $request->validate($this->aturanGuru($id, $request->all()));
        $this->service->simpanGuru($data, $id, $request->user()->id);

        return redirect('/admin/guru')->with('success', 'Data tersimpan.');
    }

    public function hapusGuru(Request $request, int $id)
    {
        $this->service->hapusGuru($id, $request->user()->id);

        return back()->with('success', 'Data dihapus.');
    }
}

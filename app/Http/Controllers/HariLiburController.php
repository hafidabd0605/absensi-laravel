<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Validasi\ValidasiData;
use App\Services\HariLiburService;
use Illuminate\Http\Request;

class HariLiburController extends Controller
{
    use ValidasiData;

    public function __construct(private HariLiburService $service) {}

    public function daftarHariLibur(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:255']);

        return view('data.daftar', $this->service->daftarHariLibur($data['q'] ?? null));
    }

    public function tambahHariLibur()
    {
        return view('data.formulir', $this->service->formulirHariLibur());
    }

    public function editHariLibur(int $id)
    {
        return view('data.formulir', $this->service->formulirHariLibur($id));
    }

    public function simpanHariLibur(Request $request)
    {
        $data = $request->validate($this->aturanHariLibur(null, $request->all()));
        $this->service->simpanHariLibur($data, null, $request->user()->id);

        return redirect('/admin/holiday')->with('success', 'Data tersimpan.');
    }

    public function ubahHariLibur(Request $request, int $id)
    {
        $data = $request->validate($this->aturanHariLibur($id, $request->all()));
        $this->service->simpanHariLibur($data, $id, $request->user()->id);

        return redirect('/admin/holiday')->with('success', 'Data tersimpan.');
    }

    public function hapusHariLibur(Request $request, int $id)
    {
        $this->service->hapusHariLibur($id, $request->user()->id);

        return back()->with('success', 'Data dihapus.');
    }

    public function buatLiburAkhirPekan(Request $request)
    {
        $data = $request->validate(['from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d|after_or_equal:from']);
        $this->service->buatLiburAkhirPekan($data);

        return back()->with('success', 'Libur akhir pekan ditambahkan.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\PerizinanService;
use Illuminate\Http\Request;

class PerizinanController extends Controller
{
    public function __construct(private PerizinanService $service) {}

    public function formulirIzin()
    {
        return view('publik.pengajuan-izin');
    }

    public function ajukanIzin(Request $request)
    {
        $data = $request->validate(['type' => 'required|in:siswa,guru', 'nomor' => 'required|string|max:24', 'tanggal_mulai' => 'required|date_format:Y-m-d', 'tanggal_selesai' => 'required|date_format:Y-m-d|after_or_equal:tanggal_mulai|before_or_equal:'.now()->addYear()->toDateString(), 'tipe_izin' => 'required|in:Sakit,Izin', 'alasan' => 'required|string|max:5000', 'bukti' => 'required|image|mimes:jpg,jpeg,png|max:2048']);
        $this->service->ajukanIzin($data, $request->file('bukti'));

        return back()->with('success', 'Pengajuan terkirim. Tunggu persetujuan petugas / wali kelas.');
    }

    public function daftarIzin(Request $request)
    {
        return view('perizinan.daftar', $this->service->daftarIzin($request->user()));
    }

    public function konfirmasiIzin(Request $request, int $id)
    {
        $data = $request->validate(['status' => 'required|in:Disetujui,Ditolak']);
        $this->service->konfirmasiIzin($id, $data, $request->user());

        return back()->with('success', 'Pengajuan diproses.');
    }

    public function tampilkanBukti(Request $request, int $id)
    {
        return response()->file($this->service->lokasiBukti($id, $request->user()), ['X-Content-Type-Options' => 'nosniff']);
    }

    public function hapusIzin(Request $request, int $id)
    {
        $this->service->hapusIzin($id, $request->user());

        return back()->with('success', 'Pengajuan dihapus.');
    }
}

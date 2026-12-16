<?php

namespace App\Http\Controllers;

use App\Services\PresensiService;
use Illuminate\Http\Request;

class PresensiController extends Controller
{
    public function __construct(private PresensiService $service) {}

    public function halamanScan()
    {
        return view('presensi.scan');
    }

    public function catatScan(Request $request)
    {
        $data = $request->validate(['unique_code' => 'required|string|max:100', 'waktu' => 'required|in:masuk,pulang']);

        return response()->json($this->service->catatScan($data['unique_code'], $data['waktu']));
    }

    public function daftarPresensiSiswa(Request $request)
    {
        $data = $request->validate(['tanggal' => 'nullable|date_format:Y-m-d', 'id_kelas' => 'nullable|integer']);

        return view('presensi.daftar', $this->service->daftarPresensiSiswa($data, $request->user()));
    }

    public function ubahPresensiSiswa(Request $request, int $id)
    {
        $data = $request->validate(['tanggal' => 'required|date_format:Y-m-d|before_or_equal:today', 'id_kehadiran' => 'required|integer|exists:tb_kehadiran,id_kehadiran', 'jam_masuk' => 'nullable|date_format:H:i', 'jam_keluar' => 'nullable|date_format:H:i|after_or_equal:jam_masuk', 'keterangan' => 'nullable|string|max:255']);
        $this->service->ubahPresensiSiswa($id, $data, $request->user());

        return back()->with('success', 'Presensi diperbarui.');
    }

    public function daftarPresensiGuru(Request $request)
    {
        $data = $request->validate(['tanggal' => 'nullable|date_format:Y-m-d', 'id_kelas' => 'nullable|integer']);

        return view('presensi.daftar', $this->service->daftarPresensiGuru($data, $request->user()));
    }

    public function ubahPresensiGuru(Request $request, int $id)
    {
        $data = $request->validate(['tanggal' => 'required|date_format:Y-m-d|before_or_equal:today', 'id_kehadiran' => 'required|integer|exists:tb_kehadiran,id_kehadiran', 'jam_masuk' => 'nullable|date_format:H:i', 'jam_keluar' => 'nullable|date_format:H:i|after_or_equal:jam_masuk', 'keterangan' => 'nullable|string|max:255']);
        $this->service->ubahPresensiGuru($id, $data, $request->user());

        return back()->with('success', 'Presensi diperbarui.');
    }
}

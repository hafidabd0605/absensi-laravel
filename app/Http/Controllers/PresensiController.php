<?php

namespace App\Http\Controllers;

use App\Services\PresensiKegiatanService;
use App\Services\PresensiService;
use Illuminate\Http\Request;

class PresensiController extends Controller
{
    public function __construct(private PresensiService $service, private PresensiKegiatanService $kegiatan) {}

    public function halamanScan()
    {
        return view('presensi.scan', $this->service->dataScan());
    }

    public function catatScan(Request $request)
    {
        $data = $request->validate(['unique_code' => 'required|string|max:100', 'id_kegiatan' => 'required_without:waktu|nullable|integer|exists:tb_kegiatan,id', 'waktu' => 'required_without:id_kegiatan|prohibits:id_kegiatan|in:masuk,pulang', 'tanggal_scan' => 'nullable|date_format:Y-m-d']);

        return response()->json($this->service->catatScan($data['unique_code'], isset($data['id_kegiatan']) ? (int) $data['id_kegiatan'] : $data['waktu'], $data['tanggal_scan'] ?? null));
    }

    public function daftarPresensiSiswa(Request $request)
    {
        $data = $request->validate(['tanggal' => 'nullable|date_format:Y-m-d', 'id_kelas' => 'nullable|integer', 'tanggal_selesai' => 'nullable|date_format:Y-m-d', 'id_kegiatan' => 'nullable|integer|exists:tb_kegiatan,id']);

        return view('presensi.daftar', $this->kegiatan->dataPresensi('siswa', $data, $request->user()));
    }

    public function ubahPresensiSiswa(Request $request, int $id)
    {
        $data = $request->validate(['tanggal' => 'required|date_format:Y-m-d|before_or_equal:today', 'id_kehadiran' => 'required|integer|exists:tb_kehadiran,id_kehadiran', 'jam_masuk' => 'nullable|date_format:H:i', 'jam_keluar' => 'nullable|date_format:H:i|after_or_equal:jam_masuk', 'keterangan' => 'nullable|string|max:255']);
        $this->service->ubahPresensiSiswa($id, $data, $request->user());

        return back()->with('success', 'Presensi diperbarui.');
    }

    public function daftarPresensiGuru(Request $request)
    {
        $data = $request->validate(['tanggal' => 'nullable|date_format:Y-m-d', 'id_kelas' => 'nullable|integer', 'tanggal_selesai' => 'nullable|date_format:Y-m-d', 'id_kegiatan' => 'nullable|integer|exists:tb_kegiatan,id']);

        return view('presensi.daftar', $this->kegiatan->dataPresensi('guru', $data, $request->user()));
    }

    public function ubahPresensiGuru(Request $request, int $id)
    {
        $data = $request->validate(['tanggal' => 'required|date_format:Y-m-d|before_or_equal:today', 'id_kehadiran' => 'required|integer|exists:tb_kehadiran,id_kehadiran', 'jam_masuk' => 'nullable|date_format:H:i', 'jam_keluar' => 'nullable|date_format:H:i|after_or_equal:jam_masuk', 'keterangan' => 'nullable|string|max:255']);
        $this->service->ubahPresensiGuru($id, $data, $request->user());

        return back()->with('success', 'Presensi diperbarui.');
    }

    public function simpanKegiatanSiswa(Request $request, int $id)
    {
        $data = $request->validate(['tanggal' => 'required|date_format:Y-m-d|before_or_equal:today', 'id_kegiatan' => 'required|integer|exists:tb_kegiatan,id', 'id_kehadiran' => 'required|integer|exists:tb_kehadiran,id_kehadiran', 'jam' => 'nullable|date_format:H:i', 'keterangan' => 'nullable|string|max:255']);
        $this->kegiatan->simpanPresensi('siswa', $id, $data, $request->user());

        return back()->with('success', 'Presensi kegiatan disimpan.');
    }

    public function simpanKegiatanGuru(Request $request, int $id)
    {
        $data = $request->validate(['tanggal' => 'required|date_format:Y-m-d|before_or_equal:today', 'id_kegiatan' => 'required|integer|exists:tb_kegiatan,id', 'id_kehadiran' => 'required|integer|exists:tb_kehadiran,id_kehadiran', 'jam' => 'nullable|date_format:H:i', 'keterangan' => 'nullable|string|max:255']);
        $this->kegiatan->simpanPresensi('guru', $id, $data, $request->user());

        return back()->with('success', 'Presensi kegiatan disimpan.');
    }
}

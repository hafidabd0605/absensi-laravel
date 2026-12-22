<?php

namespace App\Http\Controllers;

use App\Services\KegiatanService;
use Illuminate\Http\Request;

class KegiatanController extends Controller
{
    public function __construct(private KegiatanService $service) {}

    public function daftarKegiatan()
    {
        return view('kegiatan.daftar', $this->service->daftarKegiatan());
    }

    public function tambahKegiatan(Request $request)
    {
        $data = $request->validate(['nama' => 'required|string|max:100|unique:tb_kegiatan,nama', 'tanggal_perubahan' => 'required|date_format:Y-m-d|after_or_equal:1900-01-01|before:9999-12-31', 'hari' => 'required|array|min:1|max:7', 'hari.*' => 'required|integer|between:1,7|distinct', 'jam_selesai' => 'required|date_format:H:i']);
        $this->service->tambahKegiatan($data);

        return back()->with('success', 'Kegiatan ditambahkan. Jadwal berlaku sejak tanggal awal yang dipilih.');
    }

    public function ubahJadwal(Request $request, int $id)
    {
        $data = $request->validate(['tanggal_perubahan' => 'required|date_format:Y-m-d|after_or_equal:1900-01-01|before:9999-12-31', 'hari' => 'required|array|min:1|max:7', 'hari.*' => 'required|integer|between:1,7|distinct', 'jam_selesai' => 'required|date_format:H:i']);
        $this->service->ubahJadwal($id, $data);

        return back()->with('success', 'Versi jadwal ditambahkan. Jadwal baru berlaku sehari setelah tanggal perubahan.');
    }
}

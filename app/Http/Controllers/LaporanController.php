<?php

namespace App\Http\Controllers;

use App\Services\LaporanService;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function __construct(private LaporanService $service) {}

    public function tampilkanLaporan(Request $request)
    {
        $data = $request->validate(['type' => 'nullable|in:siswa,guru', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from', 'id_kelas' => 'nullable|integer', 'export' => 'nullable|in:csv']);
        $laporan = $this->service->buatLaporan($data, $request->user());
        if (($data['export'] ?? null) === 'csv') {
            return response($this->service->buatCsv($laporan), 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="laporan-'.$laporan['type'].'-'.$laporan['from'].'-'.$laporan['to'].'.csv"']);
        }

        return view('laporan.daftar', $laporan);
    }

    public function formulirCekKehadiran()
    {
        return view('publik.cek-kehadiran');
    }

    public function cekKehadiranMandiri(Request $request)
    {
        $data = $request->validate(['type' => 'required|in:siswa,guru', 'nomor' => 'required|string|max:24', 'unique_code' => 'required|string|max:64', 'month' => 'required|date_format:Y-m']);

        return view('publik.cek-kehadiran', $this->service->cekKehadiranMandiri($data));
    }
}

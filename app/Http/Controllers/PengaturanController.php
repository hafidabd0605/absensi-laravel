<?php

namespace App\Http\Controllers;

use App\Services\PengaturanService;
use Illuminate\Http\Request;

class PengaturanController extends Controller
{
    public function __construct(private PengaturanService $service) {}

    public function tampilkanPengaturan()
    {
        return view('pengaturan', ['settings' => $this->service->ambilPengaturan()]);
    }

    public function simpanPengaturan(Request $request)
    {
        $data = $request->validate(['school_name' => 'required|string|max:255', 'school_year' => 'required|string|max:255', 'jam_masuk_limit' => 'required|date_format:H:i', 'jam_pulang_standard' => 'required|date_format:H:i|after:jam_masuk_limit', 'hari_kerja' => 'required|array|min:1', 'hari_kerja.*' => 'integer|between:1,7', 'copyright' => 'nullable|string|max:255', 'logo' => 'nullable|image|mimes:png,jpg,jpeg|max:2048']);
        $this->service->simpanPengaturan($data, $request->file('logo'));

        return back()->with('success', 'Pengaturan tersimpan.');
    }
}

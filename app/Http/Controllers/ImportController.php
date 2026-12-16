<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Validasi\ValidasiData;
use App\Services\CsvService;
use App\Services\GuruService;
use App\Services\HariLiburService;
use App\Services\ImportService;
use App\Services\JurusanService;
use App\Services\KelasService;
use App\Services\PetugasService;
use App\Services\SiswaService;
use Illuminate\Http\Request;

class ImportController extends Controller
{
    use ValidasiData;

    public function __construct(private ImportService $service, private CsvService $csv) {}

    public function importSiswa(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:5120']);
        $baris = $this->csv->bacaCsv($request->file('file')->getRealPath(), SiswaService::KOLOM, false);
        $data = $this->validasiBarisCsv($baris, fn ($baris) => $this->aturanSiswa(null, $baris));
        $this->service->importSiswa($data, $request->user()->id);

        return back()->with('success', 'CSV berhasil diimpor seluruhnya.');
    }

    public function templateSiswa()
    {
        return response($this->csv->buatCsv(array_keys(SiswaService::KOLOM)), 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="template-siswa.csv"']);
    }

    public function importGuru(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:5120']);
        $baris = $this->csv->bacaCsv($request->file('file')->getRealPath(), GuruService::KOLOM, false);
        $data = $this->validasiBarisCsv($baris, fn ($baris) => $this->aturanGuru(null, $baris));
        $this->service->importGuru($data, $request->user()->id);

        return back()->with('success', 'CSV berhasil diimpor seluruhnya.');
    }

    public function templateGuru()
    {
        return response($this->csv->buatCsv(array_keys(GuruService::KOLOM)), 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="template-guru.csv"']);
    }

    public function importKelas(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:5120']);
        $baris = $this->csv->bacaCsv($request->file('file')->getRealPath(), KelasService::KOLOM, false);
        $data = $this->validasiBarisCsv($baris, fn ($baris) => $this->aturanKelas(null, $baris));
        $this->service->importKelas($data, $request->user()->id);

        return back()->with('success', 'CSV berhasil diimpor seluruhnya.');
    }

    public function templateKelas()
    {
        return response($this->csv->buatCsv(array_keys(KelasService::KOLOM)), 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="template-kelas.csv"']);
    }

    public function importJurusan(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:5120']);
        $baris = $this->csv->bacaCsv($request->file('file')->getRealPath(), JurusanService::KOLOM, false);
        $data = $this->validasiBarisCsv($baris, fn ($baris) => $this->aturanJurusan(null, $baris));
        $this->service->importJurusan($data, $request->user()->id);

        return back()->with('success', 'CSV berhasil diimpor seluruhnya.');
    }

    public function templateJurusan()
    {
        return response($this->csv->buatCsv(array_keys(JurusanService::KOLOM)), 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="template-jurusan.csv"']);
    }

    public function importHariLibur(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:5120']);
        $baris = $this->csv->bacaCsv($request->file('file')->getRealPath(), HariLiburService::KOLOM, false);
        $data = $this->validasiBarisCsv($baris, fn ($baris) => $this->aturanHariLibur(null, $baris));
        $this->service->importHariLibur($data, $request->user()->id);

        return back()->with('success', 'CSV berhasil diimpor seluruhnya.');
    }

    public function templateHariLibur()
    {
        return response($this->csv->buatCsv(array_keys(HariLiburService::KOLOM)), 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="template-holiday.csv"']);
    }

    public function importPetugas(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:5120']);
        $baris = $this->csv->bacaCsv($request->file('file')->getRealPath(), PetugasService::KOLOM, true);
        $data = $this->validasiBarisCsv($baris, fn ($baris) => $this->aturanPetugas(null, $baris));
        $this->service->importPetugas($data, $request->user()->id);

        return back()->with('success', 'CSV berhasil diimpor seluruhnya.');
    }

    public function templatePetugas()
    {
        return response($this->csv->buatCsv(array_keys(PetugasService::KOLOM)), 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="template-petugas.csv"']);
    }
}

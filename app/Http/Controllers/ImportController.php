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
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImportController extends Controller
{
    use ValidasiData;

    public function __construct(private ImportService $service, private CsvService $csv) {}

    public function importSiswa(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:5120'
        ]);

        $baris = $this->csv->bacaCsv(
            $request->file('file')->getRealPath(),
            SiswaService::KOLOM_CSV,
            false
        );

        // Konversi kelas dan jenis kelamin
        $baris = $this->normalisasiSiswaCsv($baris);

        // Validasi data setelah dikonversi
        $data = $this->validasiBarisCsv(
            $baris,
            fn ($baris) => $this->aturanSiswa(null, $baris)
        );

        $this->service->importSiswa($data, $request->user()->id);

        return back()->with('success', 'CSV berhasil diimpor seluruhnya.');
    }

    public function templateSiswa()
    {
        return response(
            $this->csv->buatCsv(array_keys(SiswaService::KOLOM_CSV)),
            200,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="template-siswa.csv"'
            ]
        );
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

    private function normalisasiSiswaCsv(array $baris): array
    {
        $hasil = [];

        // Ambil seluruh kelas aktif dari database
        $daftarKelas = DB::table('tb_kelas')
            ->join('tb_jurusan', 'tb_kelas.id_jurusan', '=', 'tb_jurusan.id')
            ->select(
                'tb_kelas.id_kelas',
                'tb_kelas.tingkat',
                'tb_kelas.index_kelas',
                'tb_jurusan.jurusan'
            )
            ->whereNull('tb_kelas.deleted_at')
            ->whereNull('tb_jurusan.deleted_at')
            ->get();

        // Buat pencarian kelas berdasarkan nama lengkap
        $kelasMap = [];

        foreach ($daftarKelas as $item) {
            $kunci = strtoupper(trim(
                "{$item->tingkat} {$item->jurusan} {$item->index_kelas}"
            ));

            $kelasMap[$kunci] = $item->id_kelas;
        }

        foreach ($daftarKelas as $item) {
            $kunci = strtoupper(trim(
                "{$item->tingkat}{$item->jurusan}{$item->index_kelas}"
            ));

            $kelasMap[$kunci] = $item->id_kelas;
        }

        foreach ($baris as $nomor => $data) {

            // Normalisasi nama kelas
            $namaKelas = preg_replace(
                '/\s+/',
                ' ',
                trim($data['kelas'] ?? '')
            );

            $kunci = strtoupper($namaKelas);

            // Cari ID kelas
            $idKelas = $kelasMap[$kunci] ?? null;

            if (! $idKelas) {
                throw ValidationException::withMessages([
                    'file' => "Baris {$nomor}: Kelas '{$namaKelas}' tidak ditemukan. Periksa kembali nama kelas."
                ]);
            }

            // Konversi jenis kelamin
            $jenisKelamin = strtoupper(trim(
                $data['jenis_kelamin'] ?? ''
            ));

            if ($jenisKelamin === 'L') {
                $jenisKelamin = 'Laki-laki';
            } elseif ($jenisKelamin === 'P') {
                $jenisKelamin = 'Perempuan';
            } else {
                throw ValidationException::withMessages([
                    'file' => "Baris {$nomor}: Jenis kelamin harus diisi L atau P."
                ]);
            }

            // Hapus kolom kelas karena database menggunakan id_kelas
            unset($data['kelas']);

            // Masukkan ID kelas hasil pencarian
            $data['id_kelas'] = $idKelas;

            // Simpan jenis kelamin hasil konversi
            $data['jenis_kelamin'] = $jenisKelamin;

            $hasil[$nomor] = $data;
        }

        return $hasil;
    }
}

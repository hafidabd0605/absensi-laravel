<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonPeriod;

class LaporanPresensiController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'jenis'    => ['nullable', 'in:siswa,guru'],
            'mulai'    => ['nullable', 'date'],
            'sampai'   => ['nullable', 'date', 'after_or_equal:mulai'],
            'id_kelas' => ['nullable', 'integer'],
        ]);

        $jenis  = $validated['jenis'] ?? 'siswa';
        $mulai  = $validated['mulai'] ?? now()->startOfMonth()->toDateString();
        $sampai = $validated['sampai'] ?? now()->endOfMonth()->toDateString();
        $kelas  = $validated['id_kelas'] ?? null;

        /*
        |--------------------------------------------------------------------------
        | 1. Ambil daftar siswa atau guru
        |--------------------------------------------------------------------------
        */

        if ($jenis === 'siswa') {

            $orang = DB::table('tb_siswa as s')
                ->leftJoin('tb_kelas as k', 'k.id_kelas', '=', 's.id_kelas')
                ->select([
                    's.id_siswa as id',
                    's.nis as nomor',
                    's.nama_siswa as nama',
                    's.id_kelas',
                    'k.tingkat',
                    'k.index_kelas',
                ])
                ->when($kelas, function ($query) use ($kelas) {
                    $query->where('s.id_kelas', $kelas);
                })
                ->orderBy('s.nama_siswa')
                ->get();

            $presensiTable = 'tb_presensi_siswa';
            $personIdColumn = 'p.id_siswa';

        } else {

            $orang = DB::table('tb_guru as g')
                ->select([
                    'g.id_guru as id',
                    'g.nuptk as nomor',
                    'g.nama_guru as nama',
                ])
                ->orderBy('g.nama_guru')
                ->get();

            $presensiTable = 'tb_presensi_guru';
            $personIdColumn = 'p.id_guru';
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Ambil data presensi sesuai rentang tanggal
        |--------------------------------------------------------------------------
        */

        $presensiQuery = DB::table($presensiTable . ' as p')
            ->join('tb_kegiatan as k', 'k.id', '=', 'p.id_kegiatan')
            ->select([
                DB::raw($personIdColumn . ' as orang_id'),
                'p.tanggal',
                'p.id_kegiatan',
                'p.id_kehadiran',
                'k.nama as nama_kegiatan',
            ])
            ->whereBetween('p.tanggal', [$mulai, $sampai]);

        if ($jenis === 'siswa' && $kelas) {
            $presensiQuery->where('p.id_kelas', $kelas);
        }

        $presensi = $presensiQuery
            ->orderBy('p.tanggal')
            ->orderBy('p.id_kegiatan')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | 3. Kode status kehadiran
        |--------------------------------------------------------------------------
        */

        $kodeKehadiran = [
            1 => 'H',
            2 => 'S',
            3 => 'I',
            4 => 'A',
        ];

        /*
        |--------------------------------------------------------------------------
        | 4. Ambil kegiatan Masuk dan Pulang
        |    Kedua kegiatan ini selalu ditampilkan.
        |--------------------------------------------------------------------------
        */

        $kegiatanTetap = DB::table('tb_kegiatan')
            ->whereIn(DB::raw('LOWER(TRIM(nama))'), ['masuk', 'pulang'])
            ->get([
                'id',
                'nama',
            ]);

        /*
        |--------------------------------------------------------------------------
        | 5. Buat seluruh tanggal dan kolom kegiatan
        |--------------------------------------------------------------------------
        */

        $kolomTanggal = [];
        $daftarKegiatan = [];

        // Buat seluruh tanggal dari mulai sampai selesai.
        $periode = CarbonPeriod::create($mulai, $sampai);

        foreach ($periode as $tanggalItem) {

            $tanggal = $tanggalItem->toDateString();

            $kolomTanggal[$tanggal] = [];

            // Masukkan kegiatan Masuk dan Pulang.
            foreach ($kegiatanTetap as $kegiatan) {

                $idKegiatan = (int) $kegiatan->id;

                $key = $tanggal . '_' . $idKegiatan;

                $kolomTanggal[$tanggal][$key] = [
                    'key' => $key,
                    'id_kegiatan' => $idKegiatan,
                    'nama' => mb_substr(
                        $kegiatan->nama,
                        0,
                        2,
                        'UTF-8'
                    ),
                    'nama_lengkap' => $kegiatan->nama,
                ];

                $daftarKegiatan[$idKegiatan] = (object) [
                    'id_kegiatan' => $idKegiatan,
                    'nama' => $kegiatan->nama,
                ];
            }
        }

        /*
        |--------------------------------------------------------------------------
        | 6. Tambahkan kegiatan lain jika ada presensi
        |--------------------------------------------------------------------------
        */

        foreach ($presensi as $item) {

            $tanggal = (string) $item->tanggal;
            $idKegiatan = (int) $item->id_kegiatan;
            $namaKegiatan = $item->nama_kegiatan;

            // Pastikan tanggal masuk dalam periode.
            if (!isset($kolomTanggal[$tanggal])) {
                continue;
            }

            // Cek apakah kegiatan Masuk atau Pulang.
            $namaNormal = mb_strtolower(
                trim($namaKegiatan),
                'UTF-8'
            );

            if (in_array($namaNormal, ['masuk', 'pulang'], true)) {
                continue;
            }

            $key = $tanggal . '_' . $idKegiatan;

            // Tambahkan kegiatan jika belum ada.
            if (!isset($kolomTanggal[$tanggal][$key])) {

                $kolomTanggal[$tanggal][$key] = [
                    'key' => $key,
                    'id_kegiatan' => $idKegiatan,
                    'nama' => mb_substr(
                        $namaKegiatan,
                        0,
                        2,
                        'UTF-8'
                    ),
                    'nama_lengkap' => $namaKegiatan,
                ];
            }

            $daftarKegiatan[$idKegiatan] = (object) [
                'id_kegiatan' => $idKegiatan,
                'nama' => $namaKegiatan,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | 7. Ubah kolom tanggal menjadi array numerik
        |--------------------------------------------------------------------------
        */

        foreach ($kolomTanggal as $tanggal => $items) {

            $kolomTanggal[$tanggal] = array_values($items);
        }

        $daftarKegiatan = collect(
            array_values($daftarKegiatan)
        );

        /*
        |--------------------------------------------------------------------------
        | 8. Inisialisasi laporan setiap siswa/guru
        |--------------------------------------------------------------------------
        */

        $laporan = [];

        foreach ($orang as $item) {

            $laporan[$item->id] = [
                'presensi' => [],
                'total' => [],
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | 9. Isi status dan hitung total H/S/I/A
        |--------------------------------------------------------------------------
        */

        foreach ($presensi as $item) {

            $orangId = (int) $item->orang_id;
            $idKegiatan = (int) $item->id_kegiatan;

            $key = (string) $item->tanggal . '_' . $idKegiatan;

            $status = $kodeKehadiran[
                (int) $item->id_kehadiran
            ] ?? '';

            // Abaikan jika orang tidak termasuk hasil filter.
            if (!isset($laporan[$orangId])) {
                continue;
            }

            // Simpan status presensi.
            $laporan[$orangId]['presensi'][$key] = $status;

            // Inisialisasi total kegiatan.
            if (!isset($laporan[$orangId]['total'][$idKegiatan])) {

                $laporan[$orangId]['total'][$idKegiatan] = [
                    'H' => 0,
                    'S' => 0,
                    'I' => 0,
                    'A' => 0,
                ];
            }

            // Hitung total kehadiran.
            if ($status !== '') {

                $laporan[$orangId]['total'][$idKegiatan][$status]++;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | 10. Ambil daftar kelas
        |--------------------------------------------------------------------------
        */

        $daftarKelas = DB::table('tb_kelas')
            ->orderBy('tingkat')
            ->orderBy('index_kelas')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | 11. Tampilkan halaman laporan
        |--------------------------------------------------------------------------
        */

        $data = compact(
    'jenis',
    'mulai',
    'sampai',
    'kelas',
    'orang',
    'kolomTanggal',
    'daftarKegiatan',
    'daftarKelas',
    'laporan'
);

if ($request->boolean('cetak')) {
    return view('laporan.presensi-cetak', $data);
}

return view('laporan.presensi', $data);
    }
}

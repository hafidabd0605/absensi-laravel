<?php

namespace App\Services;

use App\Models\Pengguna;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LaporanService
{
    public function buatLaporan(array $d, Pengguna $pengguna): array
    {
        $type = $d['type'] ?? 'siswa';
        $from = $d['from'] ?? today()->startOfMonth()->toDateString();
        $to = $d['to'] ?? today()->toDateString();
        abort_if($to < $from || Carbon::parse($from)->diffInDays($to) > 366, 422, 'Rentang maksimal 366 hari.');
        $people = CakupanDataService::daftarOrang($type, $pengguna);
        if ($type === 'siswa' && ! empty($d['id_kelas'])) {
            $people->where('id_kelas', $d['id_kelas']);
        }
        $all = ($d['export'] ?? null) === 'csv';
        $people = $all ? $people->orderBy("nama_$type")->get() : $people->orderBy("nama_$type")->paginate(30)->withQueryString();
        $records = DB::table("tb_presensi_$type")->where('id_kegiatan', DB::table('tb_kegiatan')->where('kode_lama', 'masuk')->value('id'))->whereIn("id_$type", $people->pluck("id_$type"))->whereBetween('tanggal', [$from, $to])->get()->groupBy("id_$type");
        $days = [];
        foreach (CarbonPeriod::create($from, $to) as $day) {
            if ($day->toDateString() <= today()->toDateString() && PresensiService::hariKerja($day->toDateString())) {
                $days[] = $day->toDateString();
            }
        }
        $rows = [];
        $close = DB::table('general_settings')->value('jam_pulang_standard') ?? '15:00:00';
        foreach ($people as $p) {
            $rec = ($records[$p->{"id_$type"}] ?? collect())->keyBy('tanggal');
            $row = ['nomor' => $p->{$type === 'siswa' ? 'nis' : 'nuptk'}, 'nama' => $p->{"nama_$type"}, 'hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alfa' => 0, 'belum_scan' => 0, 'terlambat' => 0];
            foreach ($rec as $a) {
                $column = [1 => 'hadir', 2 => 'sakit', 3 => 'izin', 4 => 'alfa'][$a->id_kehadiran] ?? null;
                if ($column) {
                    $row[$column]++;
                } if ($a->menit_keterlambatan > 0) {
                    $row['terlambat']++;
                }
            }
            foreach ($days as $day) {
                if (! isset($rec[$day])) {
                    $row[($day < today()->toDateString() || now()->format('H:i:s') >= $close) ? 'alfa' : 'belum_scan']++;
                }
            }
            $rows[] = $row;
        }

        return compact('type', 'from', 'to', 'rows', 'people');
    }

    public function cekKehadiranMandiri(array $d): array
    {
        $type = $d['type'];
        $p = DB::table("tb_$type")->where($type === 'siswa' ? 'nis' : 'nuptk', $d['nomor'])->where('unique_code', $d['unique_code'])->first();
        if (! $p) {
            throw ValidationException::withMessages(['nomor' => 'Identitas atau kode kartu tidak sesuai.']);
        }
        $masuk = DB::table('tb_kegiatan')->where('kode_lama', 'masuk')->value('id');
        $pulang = DB::table('tb_kegiatan')->where('kode_lama', 'pulang')->value('id');
        $rows = DB::table("tb_presensi_$type as masuk")
            ->leftJoin("tb_presensi_$type as pulang", function ($join) use ($type, $pulang) {
                $join->on("masuk.id_$type", '=', "pulang.id_$type")->on('masuk.tanggal', '=', 'pulang.tanggal')->where('pulang.id_kegiatan', $pulang);
            })
            ->where('masuk.id_kegiatan', $masuk)
            ->where("masuk.id_$type", $p->{"id_$type"})
            ->whereBetween('masuk.tanggal', [$d['month'].'-01', Carbon::parse($d['month'].'-01')->endOfMonth()->toDateString()])
            ->select('masuk.*', 'masuk.jam as jam_masuk', 'pulang.jam as jam_keluar')->orderBy('masuk.tanggal')->get();

        return ['rows' => $rows, 'person' => $p->{"nama_$type"}];
    }

    public function buatCsv(array $laporan): string
    {
        return app(CsvService::class)->buatCsv(['Nomor', 'Nama', 'Hadir', 'Sakit', 'Izin', 'Alfa', 'Belum scan', 'Terlambat'], $laporan['rows'], true);
    }
}

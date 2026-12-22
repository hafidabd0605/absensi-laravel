<?php

namespace App\Services;

use App\Models\Pengguna;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PresensiKegiatanService
{
    public function dataPresensi(string $jenis, array $filter, Pengguna $pengguna): array
    {
        $mulai = $filter['tanggal'] ?? today()->toDateString();
        $selesai = $filter['tanggal_selesai'] ?? $mulai;
        if ($selesai < $mulai || Carbon::parse($mulai)->diffInDays($selesai) > 30) {
            throw ValidationException::withMessages(['tanggal_selesai' => 'Pilih rentang berurutan maksimal 31 hari.']);
        }
        $orang = CakupanDataService::daftarOrang($jenis, $pengguna);
        if ($jenis === 'siswa' && ! empty($filter['id_kelas'])) {
            $orang->where('id_kelas', $filter['id_kelas']);
        }
        $orang = $orang->orderBy('nama_'.$jenis)->orderBy('id_'.$jenis)->paginate(50)->withQueryString();
        $kelas = DB::table('tb_kelas')->whereNull('deleted_at');
        if (! AksesService::adminSekolah($pengguna)) {
            $kelas->where('id_wali_kelas', $pengguna->id_guru);
        }
        $idOrang = $orang->pluck('id_'.$jenis);
        $catatan = DB::table('tb_presensi_'.$jenis)->whereIn('id_'.$jenis, $idOrang)->whereBetween('tanggal', [$mulai, $selesai])->get()->keyBy(fn ($r) => $r->tanggal.':'.$r->{'id_'.$jenis}.':'.$r->id_kegiatan);
        $jadwal = [];
        foreach (CarbonPeriod::create($mulai, $selesai) as $tanggal) {
            $hari = $tanggal->toDateString();
            $jadwal[$hari] = app(KegiatanService::class)->jadwalPada($hari)->filter(fn ($k) => empty($filter['id_kegiatan']) || $k->id == $filter['id_kegiatan']);
        }

        return ['jenis' => $jenis, 'mulai' => $mulai, 'selesai' => $selesai, 'orang' => $orang, 'kelas' => $kelas->get(), 'jadwal' => $jadwal, 'catatan' => $catatan, 'kegiatan' => DB::table('tb_kegiatan')->orderBy('id')->get()];
    }

    public function simpanPresensi(string $jenis, int $id, array $data, Pengguna $pengguna): void
    {
        CakupanDataService::ambilOrang($jenis, $id, $pengguna);
        abort_if($jenis === 'guru' && ! AksesService::adminSekolah($pengguna), 403);
        app(PresensiService::class)->simpanKegiatan($jenis, $id, $data);
    }
}

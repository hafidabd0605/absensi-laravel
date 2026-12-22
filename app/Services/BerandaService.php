<?php

namespace App\Services;

use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;

class BerandaService
{
    public function ringkasan(Pengguna $pengguna): array
    {
        $counts = [];
        foreach (['siswa', 'guru'] as $type) {
            $people = CakupanDataService::daftarOrang($type, $pengguna);
            $counts[$type] = ['total' => (clone $people)->count(), 'hadir' => DB::table("tb_presensi_$type")->whereIn("id_$type", $people->select("id_$type"))->where('tanggal', today()->toDateString())->where('id_kehadiran', 1)->where('id_kegiatan', DB::table('tb_kegiatan')->where('kode_lama', 'masuk')->value('id'))->count()];
        }

        return ['counts' => $counts, 'settings' => DB::table('general_settings')->first()];
    }
}

<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KegiatanService
{
    public function daftarKegiatan(): array
    {
        return ['kegiatan' => DB::table('tb_kegiatan')->orderBy('id')->get(), 'riwayat' => DB::table('tb_jadwal_kegiatan')->orderBy('berlaku_mulai')->get()->groupBy('id_kegiatan')];
    }

    public function tambahKegiatan(array $data): void
    {
        DB::transaction(function () use ($data) {
            $id = DB::table('tb_kegiatan')->insertGetId(['nama' => $data['nama'], 'created_at' => now(), 'updated_at' => now()]);
            $this->catatJadwal($id, $data, $data['tanggal_perubahan']);
            AuditService::catat('tambah-kegiatan', 'tb_kegiatan', $id, null, $data);
        });
    }

    public function ubahJadwal(int $id, array $data): void
    {
        DB::transaction(function () use ($id, $data) {
            DB::table('tb_kegiatan')->where('id', $id)->lockForUpdate()->firstOrFail();
            $mulai = Carbon::parse($data['tanggal_perubahan'])->addDay()->toDateString();
            $terakhir = DB::table('tb_jadwal_kegiatan')->where('id_kegiatan', $id)->orderByDesc('berlaku_mulai')->first();
            if ($terakhir && $mulai <= $terakhir->berlaku_mulai) {
                throw ValidationException::withMessages(['tanggal_perubahan' => 'Tanggal harus sesudah awal versi jadwal terakhir. Riwayat lama tidak ditimpa.']);
            }
            // A backdated revision may not reinterpret recorded attendance.
            foreach (['siswa', 'guru'] as $jenis) {
                if (DB::table('tb_presensi_'.$jenis)->where('id_kegiatan', $id)->where('tanggal', '>=', $mulai)->exists()) {
                    throw ValidationException::withMessages(['tanggal_perubahan' => 'Sudah ada presensi setelah tanggal perubahan. Pilih tanggal setelah presensi terakhir.']);
                }
            }
            $this->catatJadwal($id, $data, $mulai);
            AuditService::catat('ubah-jadwal-kegiatan', 'tb_kegiatan', $id, (array) $terakhir, $data + ['berlaku_mulai' => $mulai]);
        });
    }

    private function catatJadwal(int $id, array $data, string $mulai): void
    {
        $hari = array_map('intval', $data['hari']);
        sort($hari);
        DB::table('tb_jadwal_kegiatan')->insert(['id_kegiatan' => $id, 'tanggal_perubahan' => $data['tanggal_perubahan'], 'berlaku_mulai' => $mulai, 'hari' => implode(',', $hari), 'jam_selesai' => $data['jam_selesai'], 'created_at' => now(), 'updated_at' => now()]);
    }

    public function jadwalPada(string $tanggal)
    {
        $versi = DB::table('tb_jadwal_kegiatan')->where('berlaku_mulai', '<=', $tanggal)->orderByDesc('berlaku_mulai')->get()->unique('id_kegiatan')->keyBy('id_kegiatan');
        $libur = DB::table('tb_hari_libur')->where('tanggal', $tanggal)->exists();
        $hari = (string) Carbon::parse($tanggal)->dayOfWeekIso;

        return DB::table('tb_kegiatan')->orderBy('id')->get()->map(function ($kegiatan) use ($versi, $hari, $libur) {
            $kegiatan->jadwal = $versi->get($kegiatan->id);
            $kegiatan->terjadwal = ! $libur && $kegiatan->jadwal && in_array($hari, explode(',', $kegiatan->jadwal->hari), true);

            return $kegiatan;
        });
    }
}

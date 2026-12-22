<?php

namespace App\Services;

use App\Jobs\KirimWhatsapp;
use App\Models\Pengguna;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PresensiService
{
    public static function hariKerja(string $tanggal): bool
    {
        $pengaturan = DB::table('general_settings')->first();

        return in_array((string) Carbon::parse($tanggal)->dayOfWeekIso, explode(',', $pengaturan->hari_kerja ?? '1,2,3,4,5')) && ! DB::table('tb_hari_libur')->where('tanggal', $tanggal)->exists();
    }

    public function dataScan(): array
    {
        $tanggal = today()->toDateString();

        return ['tanggal' => $tanggal, 'kegiatan' => app(KegiatanService::class)->jadwalPada($tanggal)->filter(fn ($k) => $k->terjadwal)->values()];
    }

    public function catatScan(string $kode, int|string $pilihan, ?string $tanggalScan = null): array
    {
        $cocok = [];
        foreach (['siswa', 'guru'] as $jenis) {
            foreach (DB::table('tb_'.$jenis)->where('unique_code', $kode)->orWhere('rfid_code', $kode)->get() as $orang) {
                $cocok[] = [$jenis, $orang];
            }
        }
        if (count($cocok) !== 1) {
            throw ValidationException::withMessages(['unique_code' => 'Kode tidak ditemukan atau tidak unik. Hubungi admin.']);
        }
        [$jenis, $orang] = $cocok[0];
        $id = $orang->{'id_'.$jenis};
        $tanggal = today()->toDateString();
        if ($tanggalScan !== null && $tanggalScan !== $tanggal) {
            throw ValidationException::withMessages(['tanggal_scan' => 'Tanggal sudah berganti. Muat ulang halaman untuk memilih jadwal hari ini.']);
        }

        return DB::transaction(function () use ($jenis, $orang, $id, $tanggal, $pilihan) {
            DB::table('tb_'.$jenis)->where('id_'.$jenis, $id)->lockForUpdate()->firstOrFail();
            $kegiatan = DB::table('tb_kegiatan')->where(is_int($pilihan) ? 'id' : 'kode_lama', $pilihan)->lockForUpdate()->firstOrFail();
            $query = DB::table('tb_presensi_'.$jenis)->where('id_'.$jenis, $id)->where('tanggal', $tanggal)->where('id_kegiatan', $kegiatan->id);
            if ($query->exists()) {
                throw ValidationException::withMessages(['unique_code' => 'Presensi kegiatan ini sudah tercatat.']);
            }
            if ($kegiatan->kode_lama === 'pulang') {
                $masuk = DB::table('tb_presensi_'.$jenis)->where('id_'.$jenis, $id)->where('tanggal', $tanggal)->where('id_kegiatan', DB::table('tb_kegiatan')->where('kode_lama', 'masuk')->value('id'))->first();
                if (! $masuk || (int) $masuk->id_kehadiran !== 1 || ! $masuk->jam) {
                    throw ValidationException::withMessages(['unique_code' => 'Belum tercatat absen masuk.']);
                }
            }
            $jam = now()->format('H:i:s');
            $idPresensi = $this->simpanKegiatan($jenis, $id, ['id_kegiatan' => $kegiatan->id, 'tanggal' => $tanggal, 'id_kehadiran' => 1, 'jam' => $jam, 'keterangan' => '']);
            AuditService::catat('scan-'.($kegiatan->kode_lama ?? 'kegiatan'), 'tb_presensi_'.$jenis, $idPresensi);
            if (config('services.fonnte.enabled') && $orang->no_hp) {
                KirimWhatsapp::dispatch($orang->no_hp, $orang->{'nama_'.$jenis}." tercatat {$kegiatan->nama} pada $tanggal $jam.")->afterCommit();
            }

            return ['message' => $orang->{'nama_'.$jenis}." — absen {$kegiatan->nama} berhasil ($jam).", 'type' => $jenis, 'id' => $idPresensi, 'id_kegiatan' => $kegiatan->id, 'kegiatan' => $kegiatan->nama];
        }, 3);
    }

    public function simpanKegiatan(string $jenis, int $id, array $data): int
    {
        abort_unless(in_array($jenis, ['siswa', 'guru'], true), 404);

        return DB::transaction(function () use ($jenis, $id, $data) {
            $orang = DB::table('tb_'.$jenis)->where('id_'.$jenis, $id)->lockForUpdate()->firstOrFail();
            DB::table('tb_kegiatan')->where('id', $data['id_kegiatan'])->lockForUpdate()->firstOrFail();
            $kegiatan = app(KegiatanService::class)->jadwalPada($data['tanggal'])->firstWhere('id', $data['id_kegiatan']);
            if (! $kegiatan?->terjadwal) {
                throw ValidationException::withMessages(['id_kegiatan' => 'Kegiatan tidak dijadwalkan pada tanggal tersebut atau tanggal merupakan hari libur.']);
            }
            $kunci = ['id_'.$jenis => $id, 'id_kegiatan' => $kegiatan->id, 'tanggal' => $data['tanggal']];
            $tabel = 'tb_presensi_'.$jenis;
            $lama = DB::table($tabel)->where($kunci)->first();
            $jam = (int) $data['id_kehadiran'] === 1 ? ($data['jam'] ?? null) : null;
            $terlambat = 0;
            if ($jenis === 'siswa' && $kegiatan->kode_lama === 'masuk' && $jam) {
                $batas = DB::table('general_settings')->value('jam_masuk_limit') ?? '07:00:00';
                $terlambat = max(0, (int) Carbon::parse($data['tanggal'].' '.$batas)->diffInMinutes(Carbon::parse($data['tanggal'].' '.$jam), false));
            }
            $isi = ['id_kehadiran' => (int) $data['id_kehadiran'], 'jam' => $jam, 'keterangan' => $data['keterangan'] ?? '', 'menit_keterlambatan' => $terlambat, 'created_at' => $lama?->created_at ?? now(), 'updated_at' => now()];
            if ($jenis === 'siswa') {
                $isi['id_kelas'] = $lama?->id_kelas ?? $orang->id_kelas;
                $selisih = (int) ($terlambat > 0) - (int) (($lama->menit_keterlambatan ?? 0) > 0);
                if ($selisih) {
                    DB::table('tb_siswa')->where('id_siswa', $id)->update(['poin_pelanggaran' => max(0, $orang->poin_pelanggaran + $selisih)]);
                }
            }
            DB::table($tabel)->updateOrInsert($kunci, $isi);
            $idPresensi = DB::table($tabel)->where($kunci)->value('id_presensi');
            AuditService::catat('simpan-presensi-kegiatan', $tabel, $idPresensi, $lama ? (array) $lama : null, $isi + $kunci);

            return $idPresensi;
        }, 3);
    }

    public function simpanPresensiManual(string $jenis, int $id, array $data): void
    {
        // Endpoint harian dan perizinan tetap mengisi kegiatan dasar yang terjadwal.
        DB::transaction(function () use ($jenis, $id, $data) {
            DB::table('tb_'.$jenis)->where('id_'.$jenis, $id)->lockForUpdate()->firstOrFail();
            $jadwal = app(KegiatanService::class)->jadwalPada($data['tanggal'])->filter(fn ($k) => $k->kode_lama && $k->terjadwal);
            foreach ($jadwal as $kegiatan) {
                $jam = $data[$kegiatan->kode_lama === 'masuk' ? 'jam_masuk' : 'jam_keluar'] ?? null;
                if ($kegiatan->kode_lama === 'pulang' && (int) $data['id_kehadiran'] === 1 && ! $jam) {
                    continue;
                }
                $this->simpanKegiatan($jenis, $id, ['id_kegiatan' => $kegiatan->id, 'tanggal' => $data['tanggal'], 'id_kehadiran' => $data['id_kehadiran'], 'jam' => $jam, 'keterangan' => $data['keterangan'] ?? '']);
            }
        }, 3);
    }

    public function ubahPresensiSiswa(int $id, array $data, Pengguna $pengguna): void
    {
        CakupanDataService::ambilOrang('siswa', $id, $pengguna);
        $this->simpanPresensiManual('siswa', $id, $data);
    }

    public function ubahPresensiGuru(int $id, array $data, Pengguna $pengguna): void
    {
        CakupanDataService::ambilOrang('guru', $id, $pengguna);
        abort_unless(AksesService::adminSekolah($pengguna), 403);
        $this->simpanPresensiManual('guru', $id, $data);
    }
}

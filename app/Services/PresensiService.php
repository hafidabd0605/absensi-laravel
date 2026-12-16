<?php

namespace App\Services;

use App\Jobs\KirimWhatsapp;
use App\Models\Pengguna;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PresensiService
{
    public static function hariKerja(string $date): bool
    {
        $settings = DB::table('general_settings')->first();

        return in_array((string) Carbon::parse($date)->dayOfWeekIso, explode(',', $settings->hari_kerja ?? '1,2,3,4,5')) && ! DB::table('tb_hari_libur')->where('tanggal', $date)->exists();
    }

    public function catatScan(string $code, string $mode): array
    {
        $date = now()->toDateString();
        if (! self::hariKerja($date)) {
            throw ValidationException::withMessages(['unique_code' => 'Hari ini bukan hari kerja atau merupakan hari libur.']);
        }
        $matches = [];
        foreach (['siswa', 'guru'] as $type) {
            foreach (DB::table("tb_$type")->where('unique_code', $code)->orWhere('rfid_code', $code)->get() as $person) {
                $matches[] = [$type, $person];
            }
        }
        if (count($matches) !== 1) {
            throw ValidationException::withMessages(['unique_code' => 'Kode tidak ditemukan atau tidak unik. Hubungi admin.']);
        }
        [$type,$person] = $matches[0];
        $key = "id_$type";
        $id = $person->$key;

        return DB::transaction(function () use ($type, $person, $key, $id, $date, $mode) {
            // Serialize scans and permit approvals for the same person, including first scan.
            DB::table("tb_$type")->where($key, $id)->lockForUpdate()->first();
            $q = DB::table("tb_presensi_$type")->where($key, $id)->where('tanggal', $date);
            $row = $q->lockForUpdate()->first();
            $time = now()->format('H:i:s');
            if ($mode === 'masuk') {
                if ($row) {
                    throw ValidationException::withMessages(['unique_code' => 'Presensi hari ini sudah tercatat.']);
                }
                $limit = DB::table('general_settings')->value('jam_masuk_limit') ?? '07:00:00';
                $late = $type === 'siswa' ? max(0, (int) Carbon::parse("$date $limit")->diffInMinutes(now(), false)) : 0;
                $data = [$key => $id, 'tanggal' => $date, 'jam_masuk' => $time, 'id_kehadiran' => 1, 'menit_keterlambatan' => $late];
                if ($type === 'siswa') {
                    $data['id_kelas'] = $person->id_kelas;
                }
                $attendanceId = DB::table("tb_presensi_$type")->insertGetId($data, 'id_presensi');
                if ($late > 0) {
                    DB::table('tb_siswa')->where($key, $id)->increment('poin_pelanggaran');
                }
            } else {
                if (! $row || ! $row->jam_masuk || $row->id_kehadiran !== 1) {
                    throw ValidationException::withMessages(['unique_code' => 'Belum tercatat absen masuk.']);
                }
                if ($row->jam_keluar) {
                    throw ValidationException::withMessages(['unique_code' => 'Absen pulang sudah tercatat.']);
                }
                $data = ['jam_keluar' => $time];
                $q->update($data);
                $attendanceId = $row->id_presensi;
            }
            AuditService::catat('scan-'.$mode, "tb_presensi_$type", $attendanceId, $row ? (array) $row : null, $data);
            if (config('services.fonnte.enabled') && $person->no_hp) {
                KirimWhatsapp::dispatch($person->no_hp, $person->{"nama_$type"}." tercatat $mode pada $date $time.")->afterCommit();
            }

            return ['message' => $person->{"nama_$type"}." — absen $mode berhasil ($time).", 'type' => $type, 'id' => $attendanceId];
        }, 3);
    }

    public function simpanPresensiManual(string $type, int $id, array $data): void
    {
        DB::transaction(function () use ($type, $id, $data) {
            $key = "id_$type";
            $person = DB::table("tb_$type")->where($key, $id)->lockForUpdate()->firstOrFail();
            $where = [$key => $id, 'tanggal' => $data['tanggal']];
            $old = DB::table("tb_presensi_$type")->where($where)->first();
            if ($type === 'siswa') {
                $data['id_kelas'] = $old?->id_kelas ?? $person->id_kelas;
            }
            if ((int) $data['id_kehadiran'] !== 1) {
                $data['jam_masuk'] = null;
                $data['jam_keluar'] = null;
                $data['menit_keterlambatan'] = 0;
            } else {
                $limit = DB::table('general_settings')->value('jam_masuk_limit') ?? '07:00:00';
                $data['menit_keterlambatan'] = $type === 'siswa' && ! empty($data['jam_masuk']) ? max(0, (int) Carbon::parse($data['tanggal'].' '.$limit)->diffInMinutes(Carbon::parse($data['tanggal'].' '.$data['jam_masuk']), false)) : 0;
            }
            if ($type === 'siswa') {
                $delta = (int) ($data['menit_keterlambatan'] > 0) - (int) (($old->menit_keterlambatan ?? 0) > 0);
                if ($delta) {
                    DB::table('tb_siswa')->where($key, $id)->update(['poin_pelanggaran' => max(0, $person->poin_pelanggaran + $delta)]);
                }
            }
            DB::table("tb_presensi_$type")->updateOrInsert($where, $data);
            $new = DB::table("tb_presensi_$type")->where($where)->first();
            AuditService::catat('edit-presensi', "tb_presensi_$type", $new->id_presensi, $old ? (array) $old : null, (array) $new);
        });
    }

    private function dataPresensi(string $type, array $filter, Pengguna $pengguna): array
    {
        $date = ($filter['tanggal'] ?? today()->toDateString());
        $people = CakupanDataService::daftarOrang($type, $pengguna);
        if ($type === 'siswa' && ! empty($filter['id_kelas'])) {
            $people->where('id_kelas', $filter['id_kelas']);
        }
        $people = $people->orderBy("nama_$type")->paginate(50)->withQueryString();
        $attendance = DB::table("tb_presensi_$type")->where('tanggal', $date)->whereIn("id_$type", $people->pluck("id_$type"))->get()->keyBy("id_$type");
        $classes = DB::table('tb_kelas')->whereNull('deleted_at');
        if (! AksesService::adminSekolah($pengguna)) {
            $classes->where('id_wali_kelas', $pengguna->id_guru);
        }
        $closed = PresensiService::hariKerja($date) && ($date < today()->toDateString() || ($date === today()->toDateString() && now()->format('H:i:s') >= (DB::table('general_settings')->value('jam_pulang_standard') ?? '15:00:00')));

        return compact('type', 'date', 'people', 'attendance', 'closed') + ['classes' => $classes->get(), 'working' => PresensiService::hariKerja($date)];
    }

    public function daftarPresensiSiswa(array $filter, Pengguna $pengguna): array
    {
        return $this->dataPresensi('siswa', $filter, $pengguna);
    }

    public function ubahPresensiSiswa(int $id, array $data, Pengguna $pengguna): void
    {
        CakupanDataService::ambilOrang('siswa', $id, $pengguna);

        $data['keterangan'] = $data['keterangan'] ?? '';
        $this->simpanPresensiManual('siswa', $id, $data);
    }

    public function daftarPresensiGuru(array $filter, Pengguna $pengguna): array
    {
        return $this->dataPresensi('guru', $filter, $pengguna);
    }

    public function ubahPresensiGuru(int $id, array $data, Pengguna $pengguna): void
    {
        CakupanDataService::ambilOrang('guru', $id, $pengguna);
        abort_unless(AksesService::adminSekolah($pengguna), 403);
        $data['keterangan'] = $data['keterangan'] ?? '';
        $this->simpanPresensiManual('guru', $id, $data);
    }
}

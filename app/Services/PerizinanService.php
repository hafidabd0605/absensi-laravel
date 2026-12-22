<?php

namespace App\Services;

use App\Models\Pengguna;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PerizinanService
{
    public function __construct(private PresensiService $presensi) {}

    public function ajukanIzin(array $d, UploadedFile $bukti): void
    {
        if (Carbon::parse($d['tanggal_mulai'])->diffInDays($d['tanggal_selesai']) > 31) {
            throw ValidationException::withMessages(['tanggal_selesai' => 'Maksimal 31 hari.']);
        }
        $type = $d['type'];
        $person = DB::table("tb_$type")->where($type === 'siswa' ? 'nis' : 'nuptk', $d['nomor'])->first();
        if (! $person) {
            throw ValidationException::withMessages(['nomor' => 'Identitas tidak ditemukan.']);
        }
        $key = "id_$type";
        $path = $bukti->store('perizinan', 'local');
        try {
            DB::transaction(function () use ($person, $type, $key, $d, $path) {
                DB::table("tb_$type")->where($key, $person->$key)->lockForUpdate()->first();
                if (DB::table('tb_perizinan')->where($key, $person->$key)->where('status', 'Pending')->whereDate('created_at', today())->count() >= 3) {
                    throw ValidationException::withMessages(['nomor' => 'Maksimal tiga pengajuan pending per hari.']);
                }
                DB::table('tb_perizinan')->insert([$key => $person->$key, 'tanggal_mulai' => $d['tanggal_mulai'], 'tanggal_selesai' => $d['tanggal_selesai'], 'tipe_izin' => $d['tipe_izin'], 'alasan' => $d['alasan'], 'bukti' => $path, 'status' => 'Pending', 'created_at' => now(), 'updated_at' => now()]);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

    }

    private function cakupanIzin(Pengguna $pengguna)
    {
        $q = DB::table('tb_perizinan');
        if (! AksesService::boleh($pengguna, 'permits.manage')) {
            abort_unless(AksesService::boleh($pengguna, 'teacher.access'), 403);
            $q->whereIn('id_siswa', CakupanDataService::daftarOrang('siswa', $pengguna)->select('id_siswa'));
        }

        return $q;
    }

    public function daftarIzin(Pengguna $pengguna): array
    {
        $rows = $this->cakupanIzin($pengguna)->orderByDesc('id_perizinan')->paginate(25);

        return ['rows' => $rows, 'students' => DB::table('tb_siswa')->whereIn('id_siswa', $rows->pluck('id_siswa')->filter())->pluck('nama_siswa', 'id_siswa'), 'teachers' => DB::table('tb_guru')->whereIn('id_guru', $rows->pluck('id_guru')->filter())->pluck('nama_guru', 'id_guru')];
    }

    public function konfirmasiIzin(int $id, array $d, Pengguna $pengguna): void
    {
        DB::transaction(function () use ($pengguna, $id, $d) {
            $permit = $this->cakupanIzin($pengguna)->where('id_perizinan', $id)->lockForUpdate()->firstOrFail();
            if ($permit->status !== 'Pending') {
                throw ValidationException::withMessages(['status' => 'Pengajuan sudah diproses.']);
            }
            if ($d['status'] === 'Disetujui') {
                $type = $permit->id_siswa ? 'siswa' : 'guru';
                $key = "id_$type";
                $person = DB::table("tb_$type")->where($key, $permit->$key)->lockForUpdate()->firstOrFail();
                foreach (CarbonPeriod::create($permit->tanggal_mulai, $permit->tanggal_selesai) as $day) {
                    $date = $day->toDateString();
                    $kegiatan = app(KegiatanService::class)->jadwalPada($date)->filter(fn ($k) => $k->kode_lama && $k->terjadwal)->pluck('id');
                    if ($kegiatan->isEmpty()) {
                        continue;
                    }
                    // Approval cannot silently replace an existing attendance record.
                    if (DB::table("tb_presensi_$type")->where($key, $person->$key)->where('tanggal', $date)->whereIn('id_kegiatan', $kegiatan)->exists()) {
                        throw ValidationException::withMessages(['status' => "Presensi $date sudah ada. Periksa presensi sebelum menyetujui."]);
                    }
                    $this->presensi->simpanPresensiManual($type, $person->$key, ['tanggal' => $date, 'id_kehadiran' => $permit->tipe_izin === 'Sakit' ? 2 : 3, 'keterangan' => mb_substr($permit->alasan, 0, 255)]);
                }
            }
            DB::table('tb_perizinan')->where('id_perizinan', $id)->update(['status' => $d['status'], 'id_petugas' => $pengguna->id, 'updated_at' => now()]);
            AuditService::catat('izin-'.$d['status'], 'tb_perizinan', $id);
        });

    }

    public function lokasiBukti(int $id, Pengguna $pengguna): string
    {
        $p = $this->cakupanIzin($pengguna)->where('id_perizinan', $id)->firstOrFail();
        abort_unless($p->bukti && str_starts_with($p->bukti, 'perizinan/') && ! str_contains($p->bukti, '..') && Storage::disk('local')->exists($p->bukti), 404);

        return Storage::disk('local')->path($p->bukti);
    }

    public function hapusIzin(int $id, Pengguna $pengguna): void
    {
        abort_unless(AksesService::boleh($pengguna, 'permits.manage'), 403);
        $p = $this->cakupanIzin($pengguna)->where('id_perizinan', $id)->firstOrFail();
        abort_unless($p->status === 'Pending', 422, 'Pengajuan yang telah diproses disimpan sebagai riwayat.');
        DB::transaction(function () use ($id) {
            DB::table('tb_perizinan')->where('id_perizinan', $id)->delete();
            AuditService::catat('delete', 'tb_perizinan', $id);
        });
        if ($p->bukti) {
            Storage::disk('local')->delete($p->bukti);
        }

    }
}

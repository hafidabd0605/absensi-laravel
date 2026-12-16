<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HariLiburService
{
    public const KOLOM = ['tanggal' => 'Tanggal', 'keterangan' => 'Keterangan'];

    public function __construct(private PilihanDataService $pilihan) {}

    public function daftarHariLibur(?string $cari = null): array
    {
        $query = DB::table('tb_hari_libur');
        if ($cari) {
            $query->where(function ($query) use ($cari) {
                $query->orWhere('tanggal', 'like', '%'.$cari.'%');
                $query->orWhere('keterangan', 'like', '%'.$cari.'%');
            });
        }

        return $this->dataTampilan() + ['rows' => $query->orderByDesc('id')->paginate(25)->withQueryString()];
    }

    public function formulirHariLibur(?int $id = null): array
    {
        return $this->dataTampilan() + ['row' => $id ? DB::table('tb_hari_libur')->where('id', $id)->firstOrFail() : null];
    }

    private function dataTampilan(): array
    {
        return ['jenisData' => 'holiday', 'konfigurasi' => ['key' => 'id', 'title' => 'Hari Libur', 'fields' => self::KOLOM], 'options' => $this->pilihan->daftarPilihan()];
    }

    public function simpanHariLibur(array $data, ?int $id = null, ?int $idPengguna = null): void
    {
        DB::transaction(function () use ($data, $id) {
            $lama = $id ? (array) DB::table('tb_hari_libur')->where('id', $id)->firstOrFail() : null;
            $data['updated_at'] = now();
            if (! $id) {
                $data['created_at'] = now();
            }
            if ($id) {
                DB::table('tb_hari_libur')->where('id', $id)->update($data);
            } else {
                $id = DB::table('tb_hari_libur')->insertGetId($data, 'id');
            }
            AuditService::catat($lama ? 'update' : 'create', 'tb_hari_libur', $id, $lama, $data);
        });
    }

    public function hapusHariLibur(int $id, ?int $idPengguna = null): void
    {
        try {
            DB::transaction(function () use ($id) {
                $lama = (array) DB::table('tb_hari_libur')->where('id', $id)->firstOrFail();
                DB::table('tb_hari_libur')->where('id', $id)->delete();
                AuditService::catat('delete', 'tb_hari_libur', $id, $lama);
            });
        } catch (QueryException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23503'])) {
                throw ValidationException::withMessages(['data' => 'Data masih digunakan oleh kelas, presensi, atau izin.']);
            }
            throw $e;
        }
    }

    public function buatLiburAkhirPekan(array $d): void
    {
        abort_if(Carbon::parse($d['from'])->diffInDays($d['to']) > 366, 422);
        foreach (CarbonPeriod::create($d['from'], $d['to']) as $day) {
            if ($day->isWeekend()) {
                DB::table('tb_hari_libur')->insertOrIgnore(['tanggal' => $day->toDateString(), 'keterangan' => 'Akhir pekan', 'created_at' => now(), 'updated_at' => now()]);
            }
        } AuditService::catat('generate-weekend', 'tb_hari_libur');

    }
}

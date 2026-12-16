<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class PengaturanService
{
    public function ambilPengaturan()
    {
        return DB::table('general_settings')->first();
    }

    public function simpanPengaturan(array $d, ?UploadedFile $logo = null): void
    {
        unset($d['logo']);
        $d['hari_kerja'] = implode(',', array_unique($d['hari_kerja']));
        if ($logo !== null) {
            $d['logo'] = $logo->store('logos', 'public');
        } DB::transaction(function () use ($d) {
            $old = (array) DB::table('general_settings')->first();
            DB::table('general_settings')->where('id', $old['id'])->update($d);
            AuditService::catat('settings', 'general_settings', $old['id'], $old, $d);
        });

    }
}

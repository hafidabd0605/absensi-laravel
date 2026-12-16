<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([1 => 'Hadir', 2 => 'Sakit', 3 => 'Izin', 4 => 'Tanpa keterangan'] as $id => $label) {
            DB::table('tb_kehadiran')->updateOrInsert(['id_kehadiran' => $id], ['kehadiran' => $label]);
        }
        if (! DB::table('general_settings')->exists()) {
            DB::table('general_settings')->insert(['id' => 1, 'school_name' => 'Absensi Sekolah', 'school_year' => '2026/2027']);
        }
    }
}

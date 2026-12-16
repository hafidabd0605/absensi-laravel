<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class PilihanDataService
{
    public function daftarPilihan(): array
    {
        return [
            'id_kelas' => DB::table('tb_kelas')->join('tb_jurusan', 'tb_jurusan.id', '=', 'tb_kelas.id_jurusan')->whereNull('tb_kelas.deleted_at')->get()->mapWithKeys(fn($k) => [$k->id_kelas => "$k->tingkat $k->jurusan $k->index_kelas"]),
            'id_jurusan' => DB::table('tb_jurusan')->whereNull('deleted_at')->pluck('jurusan', 'id'),
            'id_wali_kelas' => DB::table('tb_guru')->pluck('nama_guru', 'id_guru'),
            'id_guru' => DB::table('tb_guru')->pluck('nama_guru', 'id_guru'),
            'jenis_kelamin' => ['Laki-laki' => 'Laki-laki', 'Perempuan' => 'Perempuan'],
            'roles' => array_combine(array_keys(config('permissions')), array_keys(config('permissions'))),
            'active' => [1 => 'Ya', 0 => 'Tidak']
        ];
    }
}

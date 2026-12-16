<?php

namespace App\Http\Controllers\Validasi;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait ValidasiData
{
    protected function aturanSiswa(?int $id = null, array $data = []): array
    {
        $unique = fn ($kolom) => Rule::unique('tb_siswa', $kolom)->ignore($id, 'id_siswa');

        return ['nis' => ['required', 'string', 'max:16', $unique('nis')], 'nama_siswa' => 'required|string|max:255', 'id_kelas' => ['required', Rule::exists('tb_kelas', 'id_kelas')->whereNull('deleted_at')], 'jenis_kelamin' => ['required', Rule::in(['Laki-laki', 'Perempuan'])], 'no_hp' => 'nullable|string|max:32', 'rfid_code' => ['nullable', 'string', 'max:100', $unique('rfid_code')]];
    }

    protected function aturanGuru(?int $id = null, array $data = []): array
    {
        $unique = fn ($kolom) => Rule::unique('tb_guru', $kolom)->ignore($id, 'id_guru');

        return ['nuptk' => ['required', 'string', 'max:24', $unique('nuptk')], 'nama_guru' => 'required|string|max:255', 'jenis_kelamin' => ['required', Rule::in(['Laki-laki', 'Perempuan'])], 'alamat' => 'nullable|string|max:5000', 'no_hp' => 'nullable|string|max:32', 'rfid_code' => ['nullable', 'string', 'max:100', $unique('rfid_code')]];
    }

    protected function aturanKelas(?int $id = null, array $data = []): array
    {
        $unique = fn ($kolom) => Rule::unique('tb_kelas', $kolom)->ignore($id, 'id_kelas');

        return ['tingkat' => 'required|string|max:10', 'id_jurusan' => ['required', Rule::exists('tb_jurusan', 'id')->whereNull('deleted_at')], 'index_kelas' => ['required', 'string', 'max:5', Rule::unique('tb_kelas', 'index_kelas')->where('tingkat', ($data['tingkat'] ?? null))->where('id_jurusan', ($data['id_jurusan'] ?? null))->ignore($id, 'id_kelas')], 'id_wali_kelas' => 'nullable|exists:tb_guru,id_guru'];
    }

    protected function aturanJurusan(?int $id = null, array $data = []): array
    {
        $unique = fn ($kolom) => Rule::unique('tb_jurusan', $kolom)->ignore($id, 'id');

        return ['jurusan' => ['required', 'string', 'max:32', $unique('jurusan')]];
    }

    protected function aturanHariLibur(?int $id = null, array $data = []): array
    {
        $unique = fn ($kolom) => Rule::unique('tb_hari_libur', $kolom)->ignore($id, 'id');

        return ['tanggal' => ['required', 'date_format:Y-m-d', $unique('tanggal')], 'keterangan' => 'required|string|max:255'];
    }

    protected function aturanPetugas(?int $id = null, array $data = []): array
    {
        $unique = fn ($kolom) => Rule::unique('users', $kolom)->ignore($id, 'id');

        return ['name' => 'required|string|max:255', 'username' => ['required', 'string', 'max:100', $unique('username')], 'email' => ['nullable', 'email', 'max:255', $unique('email')], 'password' => [$id ? 'nullable' : 'required', 'string', 'min:12', 'max:255'], 'roles' => 'required|array|min:1', 'roles.*' => [Rule::in(array_keys(config('permissions')))], 'active' => 'required|boolean', 'id_guru' => 'nullable|exists:tb_guru,id_guru'];
    }

    protected function validasiBarisCsv(array $baris, callable $aturan): array
    {
        $hasil = [];
        foreach ($baris as $nomor => $data) {
            $validator = Validator::make($data, $aturan($data));
            if ($validator->fails()) {
                throw ValidationException::withMessages(['file' => 'Baris '.$nomor.': '.implode(' ', $validator->errors()->all())]);
            }
            $hasil[$nomor] = $validator->validated();
        }

        return $hasil;
    }
}

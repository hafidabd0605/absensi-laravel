<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Validasi\ValidasiData;
use App\Services\SiswaService;
use App\Support\TableBuilder;
use Illuminate\Http\Request;

class SiswaController extends Controller
{
    use ValidasiData;

    public function __construct(private SiswaService $service) {}

    public function daftarSiswa(Request $request)
    {
        $tampilan = $this->service->dataTampilan();
        $table = $this->buildTable('siswa', $tampilan['konfigurasi'], $tampilan['options']);

        $params = $request->validate($table->rules());

        return view('data.daftar-new', ['table' => $table] + $this->service->daftarSiswa($params));
    }

    public function tambahSiswa()
    {
        return view('data.formulir', $this->service->formulirSiswa());
    }

    public function editSiswa(int $id)
    {
        return view('data.formulir', $this->service->formulirSiswa($id));
    }

    public function simpanSiswa(Request $request)
    {
        $data = $request->validate($this->aturanSiswa(null, $request->all()));
        $this->service->simpanSiswa($data, null, $request->user()->id);

        return redirect('/admin/siswa')->with('success', 'Data tersimpan.');
    }

    public function ubahSiswa(Request $request, int $id)
    {
        $data = $request->validate($this->aturanSiswa($id, $request->all()));
        $this->service->simpanSiswa($data, $id, $request->user()->id);

        return redirect('/admin/siswa')->with('success', 'Data tersimpan.');
    }

    public function hapusSiswa(Request $request, int $id)
    {
        $this->service->hapusSiswa($id, $request->user()->id);

        return back()->with('success', 'Data dihapus.');
    }

    public function hapusSiswaTerpilih(Request $request)
    {
        $data = $request->validate(['ids' => 'required|array|min:1|max:100', 'ids.*' => 'required|integer|distinct|exists:tb_siswa,id_siswa']);
        $this->service->hapusSiswaTerpilih($data['ids']);

        return back()->with('success', 'Siswa terpilih dihapus.');
    }

    protected function buildTable(string $jenisData, array $konfigurasi, array $options): TableBuilder
    {
        $table = TableBuilder::make("/admin/{$jenisData}", $konfigurasi['key'])
            ->title($konfigurasi['title'])
            ->toolbar('Tambah data', "/admin/{$jenisData}/create")
            ->search('Cari NIS, nama, kelas, HP, RFID...', 'q')
            ->columns(
                $konfigurasi['fields'],
                $options,
                except: ['password'],
                sortable: ['nis', 'nama_siswa', 'id_kelas', 'jenis_kelamin'],
            )
            ->format('roles', fn($row) => implode(', ', json_decode($row->roles, true) ?? []))
            ->format('active', fn($row) => $row->active ? 'Ya' : 'Tidak')
            ->defaultSort($konfigurasi['key'], 'desc')
            ->editAction()
            ->deleteAction()
            ->import(
                'Gunakan urutan kolom sesuai template. Untuk akun petugas, pisahkan roles dengan titik koma '
                    . '(contoh: admin;guru), active 1/0, dan password minimal 12 karakter. '
                    . 'Seluruh impor dibatalkan bila ada baris tidak valid.'
            );

        match ($jenisData) {
            'siswa' => $table
                ->filter('id_kelas', 'Kelas', 'select', ['options' => $options['id_kelas'] ?? []])
                ->filter('jenis_kelamin', 'Jenis Kelamin', 'select', ['options' => $options['jenis_kelamin'] ?? []])
                ->bulkAction('Hapus siswa terpilih', '/admin/siswa/bulk-delete', [
                    'confirm'    => 'Hapus siswa terpilih?',
                    'labelField' => 'nama_siswa',
                ]),
            'holiday' => $table
                ->filter('from', 'Dari tanggal', 'date')
                ->filter('to', 'Sampai tanggal', 'date')
                ->extra('data.extra.holiday-weekends'),
            default => null,
        };

        return $table;
    }
}

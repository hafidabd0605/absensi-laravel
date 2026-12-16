@extends('tata-letak.aplikasi', ['title' => $konfigurasi['title']])
@section('main')
    <div class="d-flex gap-2 mb-3">
        <a class="btn btn-primary" href="/admin/{{ $jenisData }}/create">Tambah data</a>
        <form class="d-flex gap-2 ms-auto"><input aria-label="Cari data" name="q" value="{{ request('q') }}"
                class="form-control" placeholder="Cari data..."><button class="btn btn-outline-primary">Cari</button></form>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        @if ($jenisData === 'siswa')
                            <th>Pilih</th>
                            @endif @foreach ($konfigurasi['fields'] as $field => $label)
                                @if ($field !== 'password')
                                    <th>{{ $label }}</th>
                                @endif
                            @endforeach
                            <th>
                                Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            @if ($jenisData === 'siswa')
                                <td><input form="bulk-delete" aria-label="Pilih {{ $row->nama_siswa }}" type="checkbox"
                                        name="ids[]" value="{{ $row->id_siswa }}"></td>
                                @endif @foreach ($konfigurasi['fields'] as $field => $label)
                                    @if ($field !== 'password')
                                        <td>{{ $field === 'roles' ? implode(', ', json_decode($row->$field, true) ?? []) : ($field === 'active' ? ($row->$field ? 'Ya' : 'Tidak') : $options[$field][$row->$field ?? ''] ?? $row->$field) }}
                                        </td>
                                    @endif
                                @endforeach
                                <td class="text-nowrap">
                                    <a class="btn btn-sm btn-outline-primary"
                                        href="/admin/{{ $jenisData }}/{{ $row->{$konfigurasi['key']} }}/edit">Edit</a>
                                    <form class="d-inline" method="post"
                                        action="/admin/{{ $jenisData }}/{{ $row->{$konfigurasi['key']} }}"
                                        onsubmit="return confirm('Hapus data ini?')">@csrf @method('DELETE')<button
                                            class="btn btn-sm btn-outline-danger">Hapus</button></form>
                                </td>
                    </tr>@empty<tr>
                            <td colspan="20" class="text-center py-4 text-secondary">Belum ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>{{ $rows->links() }}
    <details class="card mt-3">
        <summary class="card-header">Impor CSV</summary>
        <div class="card-body">
            <p>Gunakan urutan kolom sesuai template. Untuk akun petugas, pisahkan roles dengan titik koma (contoh:
                admin;guru), active 1/0, dan password minimal 12 karakter. Seluruh impor dibatalkan bila ada baris tidak
                valid.</p><a href="/admin/{{ $jenisData }}/template">Unduh template CSV</a>
            <form class="d-flex gap-2 mt-3" method="post" enctype="multipart/form-data"
                action="/admin/{{ $jenisData }}/import">@csrf<input aria-label="File CSV" type="file" name="file"
                    accept=".csv" required class="form-control"><button class="btn btn-primary">Impor</button></form>
        </div>
    </details>
    @if ($jenisData === 'siswa')
        <form id="bulk-delete" method="post" action="/admin/siswa/bulk-delete"
            onsubmit="return confirm('Hapus siswa terpilih?')" class="my-3">@csrf<button
                class="btn btn-outline-danger">Hapus siswa terpilih</button></form>
    @endif
    @if ($jenisData === 'holiday')
        <div class="card mt-3">
            <form class="card-body d-flex gap-2" method="post" action="/admin/holiday/weekends">@csrf<label>Dari <input
                        type="date" name="from" required class="form-control"></label><label>Sampai <input
                        type="date" name="to" required class="form-control"></label><button
                    class="btn btn-outline-primary">Tambahkan Sabtu & Minggu</button></form>
        </div>
    @endif
@stop

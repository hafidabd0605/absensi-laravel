@extends('tata-letak.aplikasi', ['title' => 'Laporan Kehadiran'])
@section('main')
    <form class="d-flex flex-wrap gap-2 mb-3 no-print">
        <label>Jenis<select name="type" class="form-select">
                <option value="siswa" @selected($type === 'siswa')>Siswa</option>
                <option value="guru" @selected($type === 'guru')>Guru</option>
            </select></label><label>Dari<input name="from" type="date" value="{{ $from }}" class="form-control"
                required></label><label>Sampai<input name="to" type="date" value="{{ $to }}"
                class="form-control" required></label><label>ID kelas (opsional)<input type="number" min="1"
                name="id_kelas" value="{{ request('id_kelas') }}" class="form-control"></label><button
            class="btn btn-primary align-self-end">Tampilkan</button><button name="export" value="csv"
            class="btn btn-success align-self-end">Unduh CSV</button><button type="button" onclick="window.print()"
            class="btn btn-outline-secondary align-self-end">Cetak halaman</button>
    </form>
    <p>{{ ucfirst($type) }} · {{ $from }} — {{ $to }}. Alfa dihitung untuk hari kerja tanpa presensi
        setelah batas jam pulang. Jumlah berlaku untuk peserta yang saat ini ada di kelas yang dipilih.</p>
    <div class="card">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Nama</th>
                        <th>Hadir</th>
                        <th>Sakit</th>
                        <th>Izin</th>
                        <th>Alfa</th>
                        <th>Belum scan</th>
                        <th>Terlambat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            @foreach ($row as $value)
                                <td>{{ $value }}</td>
                            @endforeach
                        </tr>
                    @empty<tr>
                            <td colspan="8">Tidak ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>{{ $people->links() }}
@stop

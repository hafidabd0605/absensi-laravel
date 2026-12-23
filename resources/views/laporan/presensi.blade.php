@extends('tata-letak.aplikasi', ['title' => 'Laporan Kehadiran'])
@php
    $warna = [
        'H' => 'green',
        'S' => 'yellow',
        'I' => 'blue',
        'A' => 'red',
    ];
@endphp
@section('main')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="bi bi-funnel text-warning mr-1"></i>
                Filter Laporan Kehadiran
            </h3>
        </div>

        <div class="card-body">
            <form method="GET" action="{{ route('laporan.presensi') }}">
                <div class="row">

                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Jenis Presensi</label>
                            <select name="jenis" id="jenis" class="form-control">
                                <option value="siswa" @selected($jenis === 'siswa')>Siswa</option>
                                <option value="guru" @selected($jenis === 'guru')>Guru</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Tanggal Mulai</label>
                            <input type="date" name="mulai" class="form-control" value="{{ $mulai }}" required>
                        </div>
                    </div>

                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Tanggal Sampai</label>
                            <input type="date" name="sampai" class="form-control" value="{{ $sampai }}" required>
                        </div>
                    </div>

                    @if ($jenis === 'siswa')
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Kelas</label>
                                <select name="id_kelas" class="form-control">
                                    <option value="">Semua Kelas</option>
                                    @foreach ($daftarKelas as $itemKelas)
                                        <option value="{{ $itemKelas->id_kelas }}" @selected((string) $kelas === (string) $itemKelas->id_kelas)>
                                            {{ $itemKelas->tingkat }} {{ $itemKelas->index_kelas }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endif

                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="d-block">&nbsp;</label>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i> Tampilkan
                            </button>

                            <button type="button" onclick="cetakLaporan(this)" class="btn btn-outline-secondary">
                                <i class="bi bi-printer"></i> Cetak
                            </button>
                        </div>
                    </div>

                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="bi bi-clipboard-data text-warning mr-1"></i>
                LAPORAN PRESENSI {{ strtoupper($jenis) }}
            </h3>
        </div>

        <div class="card-body">

            <div class="text-center mb-3">
                <h5 class="font-weight-bold mb-1">
                    LAPORAN PRESENSI {{ strtoupper($jenis) }}
                </h5>

                <div class="text-muted">
                    Periode
                    {{ \Carbon\Carbon::parse($mulai)->format('d-m-Y') }}
                    s.d.
                    {{ \Carbon\Carbon::parse($sampai)->format('d-m-Y') }}

                    @if ($jenis === 'siswa' && $kelas)
                        @php
                            $kelasTerpilih = $daftarKelas->firstWhere('id_kelas', $kelas);
                        @endphp

                        @if ($kelasTerpilih)
                            | Kelas {{ $kelasTerpilih->tingkat }}
                            {{ $kelasTerpilih->index_kelas }}
                        @endif
                    @endif
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-sm text-nowrap">
                    <thead class="text-center">
                        {{-- Baris 1 --}}
                        <tr>
                            <th class="align-middle" rowspan="3">Nama</th>

                            @foreach ($kolomTanggal as $tanggal => $kegiatans)
                                <th colspan="{{ count($kegiatans) }}" class="align-middle">
                                    {{ \Carbon\Carbon::parse($tanggal)->format('d') }}
                                </th>
                            @endforeach

                            @if ($daftarKegiatan->isNotEmpty())
                                <th colspan="{{ $daftarKegiatan->count() * 4 }}" class="align-middle">
                                    Total
                                </th>
                            @endif
                        </tr>

                        {{-- Baris 2 --}}
                        <tr>
                            @foreach ($kolomTanggal as $tanggal => $kegiatans)
                                @foreach ($kegiatans as $kegiatan)
                                    <th rowspan="2" class="align-middle" title="{{ $kegiatan['nama_lengkap'] }}">
                                        {{ $kegiatan['nama'] }}
                                    </th>
                                @endforeach
                            @endforeach

                            @foreach ($daftarKegiatan as $kegiatan)
                                <th colspan="4" class="align-middle">
                                    {{ $kegiatan->nama }}
                                </th>
                            @endforeach
                        </tr>

                        {{-- Baris 3 --}}
                        <tr>
                            @foreach ($daftarKegiatan as $kegiatan)
                                <th class="text-success">H</th>
                                <th class="text-warning">S</th>
                                <th class="text-info">I</th>
                                <th class="text-danger">A</th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($orang as $itemOrang)
                            <tr>
                                <td class="font-weight-bold">
                                    {{ $itemOrang->nama }}
                                </td>

                                {{-- Status setiap tanggal dan kegiatan --}}
                                @foreach ($kolomTanggal as $tanggal => $kegiatans)
                                    @foreach ($kegiatans as $kegiatan)
                                        <td class="text-center"
                                            style="background-color: {{ $warna[$laporan[$itemOrang->id]['presensi'][$kegiatan['key']] ?? ''] ?? '#CCCCCC' }};">
                                            {{ $laporan[$itemOrang->id]['presensi'][$kegiatan['key']] ?? '' }}
                                        </td>
                                    @endforeach
                                @endforeach

                                {{-- Rekap total H/S/I/A per kegiatan --}}
                                @foreach ($daftarKegiatan as $kegiatan)
                                    @foreach (['H', 'S', 'I', 'A'] as $status)
                                        <td class="text-center">
                                            {{ $laporan[$itemOrang->id]['total'][$kegiatan->id_kegiatan][$status] ?? 0 }}
                                        </td>
                                    @endforeach
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td class="text-center text-muted"
                                    colspan="{{ 1 + collect($kolomTanggal)->sum(fn($items) => count($items)) + $daftarKegiatan->count() * 4 }}">
                                    Tidak ada data orang sesuai filter.
                                </td>
                            </tr>
                        @endforelse

                        @if ($orang->isNotEmpty() && empty($kolomTanggal))
                            <tr>
                                <td class="text-center text-muted" colspan="1">
                                    Belum ada data presensi pada periode ini.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            <div class="mt-2">
                <small class="text-muted">
                    <strong>Keterangan:</strong>
                    <span class="text-success">H</span> = Hadir &nbsp; |
                    <span class="text-danger">S</span> = Sakit &nbsp; |
                    <span class="text-primary">I</span> = Izin &nbsp; |
                    <span class="text-secondary">A</span> = Alpa
                </small>
            </div>

        </div>
    </div>
@stop

@push('scripts')
    <style>
        @media print {

            .main-header,
            .main-sidebar,
            .main-footer,
            .content-header,
            .card:first-child,
            .no-print {
                display: none !important;
            }

            .content-wrapper {
                margin-left: 0 !important;
                padding: 0 !important;
            }

            .card {
                border: none !important;
                box-shadow: none !important;
            }

            .card-body {
                padding: 0 !important;
            }

            .table-responsive {
                overflow: visible !important;
            }

            table {
                width: 100% !important;
                font-size: 9px !important;
            }

            th,
            td {
                padding: 3px !important;
            }

            thead {
                display: table-header-group;
            }

            tr {
                page-break-inside: avoid;
            }
        }
    </style>
    <script>
        function cetakLaporan(button) {
            const form = button.closest('form');
            const params = new URLSearchParams(new FormData(form));

            params.set('cetak', '1');

            window.open(
                `{{ route('laporan.presensi') }}?${params.toString()}`,
                '_blank'
            );
        }
    </script>
@endpush

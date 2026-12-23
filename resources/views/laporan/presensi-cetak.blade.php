<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Presensi</title>

    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 9px;
            color: #000;
            margin: 0;
        }

        .judul {
            text-align: center;
            margin-bottom: 12px;
        }

        .judul h3 {
            font-size: 14px;
            margin: 0 0 5px;
        }

        .judul p {
            margin: 0;
            font-size: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 3px;
            font-size: 8px;
        }

        th {
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
        }

        td {
            vertical-align: middle;
        }

        .nama {
            font-weight: bold;
            min-width: 110px;
            white-space: nowrap;
        }

        .text-center {
            text-align: center;
        }

        .keterangan {
            margin-top: 8px;
            font-size: 9px;
        }

        thead {
            display: table-header-group;
        }

        tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .H {
            background-color: #008000 !important;
            color: #fff !important;
        }

        .S {
            background-color: #ffff00 !important;
            color: #000 !important;
        }

        .I {
            background-color: #0000ff !important;
            color: #fff !important;
        }

        .A {
            background-color: #ff0000 !important;
            color: #fff !important;
        }

        @media print {
            body {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>

<body>

    <div class="judul">
        <h3>LAPORAN PRESENSI {{ strtoupper($jenis) }}</h3>

        <p>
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
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th rowspan="3">Nama</th>

                @foreach ($kolomTanggal as $tanggal => $kegiatans)
                    <th colspan="{{ count($kegiatans) }}">
                        {{ \Carbon\Carbon::parse($tanggal)->format('d') }}
                    </th>
                @endforeach

                @if ($daftarKegiatan->isNotEmpty())
                    <th colspan="{{ $daftarKegiatan->count() * 4 }}">
                        Total
                    </th>
                @endif
            </tr>

            <tr>
                @foreach ($kolomTanggal as $tanggal => $kegiatans)
                    @foreach ($kegiatans as $kegiatan)
                        <th rowspan="2" title="{{ $kegiatan['nama_lengkap'] }}">
                            {{ $kegiatan['nama'] }}
                        </th>
                    @endforeach
                @endforeach

                @foreach ($daftarKegiatan as $kegiatan)
                    <th colspan="4">
                        {{ $kegiatan->nama }}
                    </th>
                @endforeach
            </tr>

            <tr>
                @foreach ($daftarKegiatan as $kegiatan)
                    <th>H</th>
                    <th>S</th>
                    <th>I</th>
                    <th>A</th>
                @endforeach
            </tr>
        </thead>

        <tbody>
            @forelse ($orang as $itemOrang)
                <tr>
                    <td class="nama">
                        {{ $itemOrang->nama }}
                    </td>

                    @foreach ($kolomTanggal as $tanggal => $kegiatans)
                        @foreach ($kegiatans as $kegiatan)
                            @php
                                $status = $laporan[$itemOrang->id]['presensi'][$kegiatan['key']] ?? '';
                            @endphp

                            <td class="text-center {{ $status }}">
                                {{ $status }}
                            </td>
                        @endforeach
                    @endforeach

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
                    <td colspan="{{ 1 + collect($kolomTanggal)->sum(fn($items) => count($items)) + $daftarKegiatan->count() * 4 }}"
                        class="text-center">
                        Tidak ada data orang sesuai filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="keterangan">
        <strong>Keterangan:</strong>
        H = Hadir &nbsp; | &nbsp;
        S = Sakit &nbsp; | &nbsp;
        I = Izin &nbsp; | &nbsp;
        A = Alpa
    </div>

    <script>
        window.addEventListener('load', function() {
            setTimeout(function() {
                window.print();
            }, 500);
        });
    </script>

</body>

</html>

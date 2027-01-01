@extends('tata-letak.aplikasi', ['title' => 'Kartu QR'])

@section('main')

    <div class="d-flex gap-2 mb-3 no-print">
        @can('qr.generate')
            <a href="/qr?type=siswa" class="btn btn-outline-primary">Siswa</a>
            <a href="/qr?type=guru" class="btn btn-outline-primary">Guru</a>
        @endcan

        <a href="/qr/{{ $type }}/zip" class="btn btn-primary">
            Unduh semua QR (ZIP)
        </a>

        <a href="{{ route('qr.cetak', [
            'type' => $type,
            'id_kelas' => $type === 'siswa' ? $id_kelas : null,
        ]) }}"
            target="_blank" class="btn btn-outline-secondary">
            Cetak QR
        </a>
    </div>

    @if ($type === 'siswa')
        <form method="GET" action="/qr" class="mb-3 no-print">
            <input type="hidden" name="type" value="siswa">

            <label class="form-label fw-bold">
                Pilih Tingkat, Jurusan dan Kelas
            </label>

            <select name="id_kelas" class="form-select" onchange="this.form.submit()">

                <option value="">-- Pilih Kelas --</option>

                @foreach ($kelas as $k)
                    <option value="{{ $k->id_kelas }}" @selected($id_kelas == $k->id_kelas)>

                        {{ $k->tingkat }}
                        {{ $k->jurusan }}
                        {{ $k->index_kelas }}

                    </option>
                @endforeach
            </select>
        </form>
    @endif

    <p class="no-print text-secondary">
        Kode QR lama tetap berlaku setelah impor. Jaga kerahasiaan kartu.
    </p>

    @if ($type === 'siswa' && empty($id_kelas))
        <div class="alert alert-info">
            Silakan pilih kelas terlebih dahulu untuk menampilkan kartu QR siswa.
        </div>
    @else
        <div class="qr-grid">
            @foreach ($people as $p)
                <div class="qr-card">
                    <div class="qr-content">
                        <img src="{{ $p->qr }}" alt="Kartu QR {{ $p->{'nama_' . $type} }}">

                        <a class="no-print" href="/qr/{{ $type }}/{{ $p->{'id_' . $type} }}?download=1">
                            Unduh PNG
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="no-print mt-3">
        {{ $people->links() }}
    </div>

    <style>
        .qr-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 8px;
        }

        .qr-card {
            min-width: 0;
            text-align: center;
            border: 1px solid #ddd;
            padding: 5px;
            border-radius: 5px;
            break-inside: avoid;
        }

        .qr-content img {
            width: 100%;
            max-width: 130px;
            height: auto;
            display: block;
            margin: auto;
        }

        .qr-name {
            font-size: 10px;
            font-weight: bold;
            margin-top: 3px;
            overflow-wrap: anywhere;
        }

        @media screen and (max-width: 768px) {
            .qr-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 8mm;
            }

            .no-print {
                display: none !important;
            }

            .qr-grid {
                grid-template-columns: repeat(6, minmax(0, 1fr));
                gap: 4px;
            }

            .qr-card {
                border: 1px solid #999;
                padding: 3px;
                border-radius: 0;
                break-inside: avoid;
            }

            .qr-content img {
                width: 100%;
                max-width: 100px;
            }

            .qr-name {
                font-size: 8px;
                margin-top: 2px;
            }

            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>

@stop

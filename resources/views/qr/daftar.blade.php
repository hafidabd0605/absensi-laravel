@extends('tata-letak.aplikasi', ['title' => 'Kartu QR'])
@section('main')
    <div class="d-flex gap-2 mb-3 no-print">
        @can('qr.generate')
            <a href="/qr?type=siswa" class="btn btn-outline-primary">Siswa</a>
            <a href="/qr?type=guru" class="btn btn-outline-primary">Guru</a>
        @endcan
        <a href="/qr/{{ $type }}/zip" class="btn btn-primary">Unduh semua QR (ZIP)</a>
        <button onclick="window.print()" class="btn btn-outline-secondary">Cetak halaman</button>
    </div>
    <p class="no-print text-secondary">Kode QR lama tetap berlaku setelah impor. Jaga kerahasiaan kartu.</p>
    <div class="row">
        @foreach ($people as $p)
            <div class="col-md-4 qr-card">
                <div class="card text-center">
                    <div class="card-body">
                        <img width="220" src="{{ $p->qr }}" alt="Kartu QR {{ $p->{'nama_' . $type} }}">
                        <div><a class="no-print" href="/qr/{{ $type }}/{{ $p->{'id_' . $type} }}?download=1">Unduh
                                PNG</a></div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    {{ $people->links() }}
@stop

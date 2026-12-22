@extends('tata-letak.aplikasi', ['title' => 'Pengaturan Kegiatan Presensi'])
@section('main')
<div class="d-flex gap-2 mb-3"><a href="/presensi/siswa" class="btn btn-outline-primary">Presensi Siswa</a><a href="/presensi/guru" class="btn btn-outline-primary">Presensi Guru</a></div>
<div class="alert alert-info">Setiap kegiatan memiliki hari sendiri, berlaku untuk siswa dan guru. Kegiatan baru berlaku sejak tanggal awal. Perubahan hari berlaku <strong>sehari setelah tanggal perubahan</strong>: perubahan 9 Desember berarti jadwal lama sampai 9 Desember dan jadwal baru mulai 10 Desember. Hari libur sekolah tetap berlaku.</div>
<div class="card mb-3"><div class="card-header">Tambah kegiatan</div><div class="card-body">
<form method="post" action="/presensi/kegiatan" class="row g-3">@csrf
<div class="col-md-4"><label class="form-label">Nama kegiatan</label><input class="form-control" name="nama" value="{{ old('nama') }}" maxlength="100" required placeholder="Contoh: Pramuka"></div>
<div class="col-md-4"><label class="form-label">Tanggal awal berlaku</label><input type="date" class="form-control" name="tanggal_perubahan" value="{{ old('tanggal_perubahan', today()->toDateString()) }}" min="1900-01-01" required></div>
<div class="col-md-4"><label class="form-label">Batas pencatatan harian</label><input type="time" class="form-control" name="jam_selesai" value="{{ old('jam_selesai', '15:00') }}" required><small>Setelah jam ini, presensi kosong tampil Tanpa keterangan.</small></div>
<div class="col-12">@foreach([1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',7=>'Minggu'] as $nilai=>$hari)<label class="me-3"><input type="checkbox" name="hari[]" value="{{ $nilai }}" @checked(in_array($nilai, old('hari', [])))> {{ $hari }}</label>@endforeach</div>
<div><button class="btn btn-primary">Tambah kegiatan</button></div></form></div></div>
@foreach($kegiatan as $k)
<div class="card mb-3"><div class="card-header"><strong>{{ $k->nama }}</strong></div><div class="card-body">
<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Tanggal pengaturan</th><th>Mulai berlaku</th><th>Berlaku sampai</th><th>Hari</th><th>Batas harian</th></tr></thead><tbody>
@foreach($riwayat->get($k->id, collect())->values() as $i=>$r)
<tr><td>{{ $r->tanggal_perubahan === '1000-01-01' ? 'Pengaturan awal / migrasi' : $r->tanggal_perubahan }}</td><td>{{ $r->berlaku_mulai === '1000-01-01' ? 'Data awal' : $r->berlaku_mulai }}</td><td>{{ isset($riwayat[$k->id][$i+1]) ? \Carbon\Carbon::parse($riwayat[$k->id][$i+1]->berlaku_mulai)->subDay()->toDateString() : 'Seterusnya' }}</td><td>@foreach(explode(',', $r->hari) as $h){{ [1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',7=>'Minggu'][(int)$h] }}{{ $loop->last ? '' : ', ' }}@endforeach</td><td>{{ substr($r->jam_selesai, 0, 5) }}</td></tr>
@endforeach
</tbody></table></div>
<details><summary class="text-primary">Tambah perubahan jadwal {{ $k->nama }}</summary>
<form method="post" action="/presensi/kegiatan/{{ $k->id }}/jadwal" class="row g-3 mt-1">@csrf
<div class="col-md-6"><label class="form-label">Tanggal perubahan (jadwal baru mulai besoknya)</label><input type="date" class="form-control" name="tanggal_perubahan" value="{{ today()->toDateString() }}" min="1900-01-01" required></div>
<div class="col-md-6"><label class="form-label">Batas pencatatan harian</label><input type="time" class="form-control" name="jam_selesai" value="{{ substr($riwayat->get($k->id)->last()->jam_selesai,0,5) }}" required></div>
<div class="col-12">@foreach([1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',7=>'Minggu'] as $nilai=>$hari)<label class="me-3"><input type="checkbox" name="hari[]" value="{{ $nilai }}" @checked(in_array((string)$nilai, explode(',', $riwayat->get($k->id)->last()->hari), true))> {{ $hari }}</label>@endforeach</div>
<div><button class="btn btn-primary">Simpan versi jadwal baru</button></div></form>
</details></div></div>
@endforeach
@stop

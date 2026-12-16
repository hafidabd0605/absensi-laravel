@extends('tata-letak.publik')
@section('main')
<h2 class="h4 mb-3">Pengajuan izin / sakit</h2><form method="post" action="/izin/submit" enctype="multipart/form-data">@csrf
<label class="form-label" for="type">Jenis</label><select id="type" name="type" class="form-select mb-3"><option value="siswa" @selected(old('type')==='siswa')>Siswa</option><option value="guru" @selected(old('type')==='guru')>Guru</option></select>
<label class="form-label" for="nomor">NIS / NUPTK</label><input id="nomor" name="nomor" value="{{ old('nomor') }}" class="form-control mb-3" required>
<div class="row">@foreach(['tanggal_mulai'=>'Mulai','tanggal_selesai'=>'Selesai'] as $field=>$label)<div class="col-md-6 mb-3"><label for="{{ $field }}">{{ $label }}</label><input type="date" id="{{ $field }}" name="{{ $field }}" value="{{ old($field) }}" class="form-control" required></div>@endforeach</div>
<label for="tipe_izin">Jenis izin</label><select id="tipe_izin" name="tipe_izin" class="form-select mb-3"><option>Sakit</option><option @selected(old('tipe_izin')==='Izin')>Izin</option></select><label for="alasan">Alasan</label><textarea id="alasan" name="alasan" required class="form-control mb-3">{{ old('alasan') }}</textarea><label for="bukti">Bukti JPG / PNG, maksimal 2 MB</label><input type="file" id="bukti" name="bukti" accept="image/jpeg,image/png" required class="form-control mb-3"><button class="btn btn-primary">Kirim pengajuan</button></form>
@stop

@extends('adminlte::master')
@section('title','Absensi Sekolah')
@section('body')
<div class="container py-5" style="max-width:800px"><h1 class="mb-4">Absensi Sekolah</h1><nav class="mb-4"><a class="me-3" href="/login">Login petugas</a><a class="me-3" href="/izin">Pengajuan izin</a><a href="/cek-kehadiran">Cek kehadiran</a></nav>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<p class="mb-1">{{ $error }}</p>@endforeach</div>@endif
<div class="card"><div class="card-body">@yield('main')</div></div></div>
@stop

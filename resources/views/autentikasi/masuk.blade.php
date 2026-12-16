@extends('tata-letak.publik')
@section('main')
<h2 class="h4 mb-4">Masuk ke akun Anda</h2><form method="post" action="{{ route('login') }}">@csrf
<div class="mb-3"><label for="username" class="form-label">Username</label><input id="username" name="username" class="form-control" value="{{ old('username') }}" required autocomplete="username" autofocus></div>
<div class="mb-3"><label for="password" class="form-label">Password</label><input id="password" name="password" type="password" class="form-control" required autocomplete="current-password"></div>
<label class="mb-3"><input type="checkbox" name="remember" value="1"> Ingat saya</label><button class="btn btn-primary d-block w-100">Masuk</button></form>
@stop

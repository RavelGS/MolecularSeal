@extends('layouts.app')
@section('title', 'Daftar siswa')

@section('content')
<header class="page-title"><p class="eyebrow">Ruang siswa</p><h1>Buat akun siswa</h1></header>
<form class="panel stack narrow" method="post" action="{{ route('register.store') }}">
    @csrf
    <label>Nama <input name="name" required autocomplete="name" maxlength="100" value="{{ old('name') }}"></label>
    <label>Email <input type="email" name="email" required autocomplete="email" value="{{ old('email') }}"></label>
    <label>Kata sandi <input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
    <label>Ulangi kata sandi <input type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"></label>
    <div class="actions"><button class="button primary" type="submit">Daftar</button><a href="{{ route('login') }}">Sudah punya akun?</a></div>
</form>
@endsection

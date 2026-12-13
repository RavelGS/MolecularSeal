@extends('layouts.app')
@section('title', 'Masuk')

@section('content')
<header class="page-title"><p class="eyebrow">Ruang kelas</p><h1>Masuk</h1><p>Gunakan akun guru, siswa, atau tim konten.</p></header>
<div class="two-columns">
    <form class="panel stack" method="post" action="{{ route('login.store') }}">
        @csrf
        <label>Email <input type="email" name="email" required autocomplete="username" value="{{ old('email') }}"></label>
        <label>Kata sandi <input type="password" name="password" required autocomplete="current-password"></label>
        <div class="actions"><button class="button primary" type="submit">Masuk</button><a href="{{ route('register') }}">Daftar sebagai siswa</a></div>
    </form>
    @env('local')
        <section class="panel stack compact">
            <h2>Akun demo lokal</h2>
            <dl class="demo-accounts">
                <dt>Guru</dt><dd>guru@molecular.test</dd>
                <dt>Siswa</dt><dd>siswa@molecular.test</dd>
                <dt>Tim konten</dt><dd>editor@molecular.test</dd>
            </dl>
            <p>Kata sandi demo <code>MolecularDemo-0818!</code></p>
        </section>
    @endenv
</div>
@endsection

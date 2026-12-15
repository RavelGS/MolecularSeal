@extends('layouts.app')
@section('title', 'Masuk')

@section('content')
<header class="page-title">
    <p class="eyebrow">Ruang kelas</p>
    <h1>Masuk</h1>
    <p>Gunakan akun guru, siswa, atau tim konten untuk melanjutkan.</p>
</header>

<div class="two-columns">
    <form class="panel stack compact" method="post" action="{{ route('login.store') }}">
        @csrf
        <label>Email
            <input type="email" name="email" required autocomplete="username" placeholder="nama@email.com" value="{{ old('email') }}">
        </label>
        <label>Kata sandi
            <span class="password-wrap">
                <input id="login-password" type="password" name="password" required autocomplete="current-password">
                <button type="button" class="password-toggle" data-toggle-password="login-password">Lihat</button>
            </span>
        </label>
        <div class="actions" style="margin-top:4px;">
            <button class="button primary" type="submit">Masuk</button>
            <a class="button small" href="{{ route('register') }}">Daftar sebagai siswa</a>
        </div>
    </form>

    @env('local')
        <section class="panel stack compact">
            <div>
                <p class="eyebrow">Lingkungan lokal</p>
                <h2>Akun demo</h2>
            </div>
            <dl class="demo-accounts">
                <dt>Guru</dt><dd>guru@molecular.test</dd>
                <dt>Siswa</dt><dd>siswa@molecular.test</dd>
                <dt>Tim konten</dt><dd>editor@molecular.test</dd>
            </dl>
            <p class="muted">Kata sandi demo: <code>MolecularDemo-0818!</code></p>
        </section>
    @else
        <aside class="auth-intro">
            <p class="eyebrow">Portal Pembelajaran Hemostasis</p>
            <h2>Satu portal untuk buku, kuis, dan kelas.</h2>
            <ul>
                <li><strong>Siswa:</strong> gabung dengan kode kelas, kerjakan kasus, dan tinjau pembahasan resmi.</li>
                <li><strong>Guru:</strong> kelola kelas, pantau nilai serta durasi siswa, dan ekspor rekap CSV.</li>
                <li><strong>Tamu:</strong> dapat langsung mencoba <a href="{{ route('book.index') }}">E-book interaktif</a> tanpa login.</li>
            </ul>
        </aside>
    @endenv
</div>
@endsection

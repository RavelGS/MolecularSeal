@extends('layouts.app')
@section('title', 'Daftar siswa')

@section('content')
<header class="page-title">
    <p class="eyebrow">Ruang siswa</p>
    <h1>Buat akun siswa</h1>
    <p>Daftar untuk bergabung ke kelas dan menyimpan riwayat pengerjaan tugas.</p>
</header>

<div class="two-columns">
    <form class="panel stack compact" method="post" action="{{ route('register.store') }}">
        @csrf
        <label>Nama lengkap
            <input name="name" required autocomplete="name" maxlength="100" placeholder="Nama Anda" value="{{ old('name') }}">
        </label>
        <label>Email
            <input type="email" name="email" required autocomplete="email" placeholder="nama@email.com" value="{{ old('email') }}">
        </label>
        <label>Kata sandi (min. 8 karakter)
            <span class="password-wrap">
                <input id="reg-password" type="password" name="password" minlength="8" required autocomplete="new-password">
                <button type="button" class="password-toggle" data-toggle-password="reg-password">Lihat</button>
            </span>
        </label>
        <label>Ulangi kata sandi
            <span class="password-wrap">
                <input id="reg-password-confirm" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
                <button type="button" class="password-toggle" data-toggle-password="reg-password-confirm">Lihat</button>
            </span>
        </label>
        <div class="actions" style="margin-top:4px;">
            <button class="button primary" type="submit">Daftar</button>
            <a class="button small" href="{{ route('login') }}">Sudah punya akun?</a>
        </div>
    </form>

    <aside class="auth-intro">
        <p class="eyebrow">Langkah Setelah Mendaftar</p>
        <h2>Langsung masuk ke ruang kelas.</h2>
        <ul>
            <li>Masukkan <strong>kode kelas</strong> dari pengajar pada kolom <em>Gabung kelas</em>.</li>
            <li>Pilihan pertama pada setiap soal wajib tercatat otomatis sebagai nilai resmi.</li>
            <li>Pelajari alur lengkapnya kapan saja di <a href="{{ route('tutorial') }}">halaman Tutorial</a>.</li>
        </ul>
    </aside>
</div>
@endsection

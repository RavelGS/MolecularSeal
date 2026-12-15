@extends('layouts.app')
@section('title', 'Unduh Aplikasi')

@section('content')
<header class="page-title split">
    <div>
        <p class="eyebrow">Aplikasi Android</p>
        <h1>Unduh Molecular Seal AR</h1>
        <p>Pasang aplikasi di ponsel Android untuk melihat model 3D AR pada buku dan mengerjakan kuis kelas.</p>
    </div>
    @auth
        @if(auth()->user()->role === 'editor')
            <a class="button small" href="{{ route('editor.app.index') }}">Kelola APK &amp; QR &rarr;</a>
        @endif
    @endauth
</header>

<div class="room-grid">
    <section class="panel stack">
        @if($active)
            <div class="stack compact" style="gap:5px;">
                <span class="badge done" style="width:fit-content;">Versi {{ $active['version'] }}</span>
                <h2>Molecular Seal untuk Android</h2>
                <p class="muted">
                    Ukuran {{ $active['size_label'] ?? '-' }}
                    · Diperbarui {{ \Carbon\Carbon::parse($active['published_at'])->format('d/m/Y') }}
                </p>
            </div>

            @if(!empty($active['notes']))
                <div class="panel" style="background:var(--paper); padding:12px 14px;">
                    <p class="eyebrow" style="margin-bottom:4px;">Yang Baru</p>
                    <p style="white-space:pre-line; font-size:.9rem;">{{ $active['notes'] }}</p>
                </div>
            @endif

            <div class="actions">
                <a href="{{ $directUrl }}" class="button primary" style="min-height:42px; padding-inline:20px;">
                    Unduh Aplikasi ({{ $active['version'] }})
                </a>
            </div>
        @else
            <div class="stack compact">
                <span class="badge working" style="width:fit-content;">Segera Tersedia</span>
                <h2>Aplikasi sedang disiapkan</h2>
                <p class="muted">File aplikasi Android belum tersedia saat ini. Sambil menunggu, Anda tetap bisa membaca E-book dan menonton animasi 3D langsung di web.</p>
                <div class="actions">
                    <a href="{{ route('book.index') }}" class="button primary">Buka E-book</a>
                    <a href="{{ route('home') }}#animasi-3d" class="button">Tonton Animasi 3D</a>
                </div>
            </div>
        @endif

        <div class="stack compact" style="border-top:1px solid var(--line); padding-top:14px;">
            <h3>Cara Memasang di Android</h3>
            <ol style="margin:0; padding-left:20px; color:var(--muted); font-size:.9rem; display:grid; gap:5px;">
                <li>Ketuk tombol <strong>Unduh Aplikasi</strong> di atas atau pindai kode QR di samping lewat ponsel Anda.</li>
                <li>Buka file yang selesai diunduh dari notifikasi atau folder <em>Download</em>.</li>
                <li>Jika muncul peringatan keamanan, pilih <strong>Izinkan dari sumber ini</strong>, lalu ketuk <strong>Instal</strong>.</li>
                <li>Buka aplikasi, lalu arahkan kamera ke halaman buku berpenanda AR atau masukkan kode kelas Anda.</li>
            </ol>
        </div>
    </section>

    <aside class="panel stack compact" style="justify-items:center; text-align:center;">
        <p class="eyebrow">Pindai dari Ponsel</p>
        <h2>Buka di Android</h2>
        <p class="muted" style="font-size:.86rem;">Arahkan kamera ponsel Anda ke kode QR ini untuk langsung membuka halaman unduh di Android.</p>
        <div class="qr-frame" data-qr-box data-qr-url="{{ $landingUrl }}" data-qr-size="210" aria-label="Kode QR unduh aplikasi Molecular Seal"></div>
    </aside>
</div>
@endsection

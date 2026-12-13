@extends('layouts.app')

@section('content')
<section class="home-hero">
    <div class="hero-copy">
        <p class="eyebrow">Cerita-kuis hemostasis</p>
        <h1>Amati, pilih,<br>lalu ikuti ceritanya.</h1>
        <p>Ikuti pengamatan Nara tentang respons tubuh setelah pembuluh terluka. Pilihan di setiap halaman membawa Anda ke bukti, materi, atau kuis berikutnya.</p>
        <div class="actions">
            <a href="{{ route('book.index') }}" class="button primary">Buka e-book</a>
            <a href="{{ auth()->check() ? route('portal') : route('login') }}" class="button">Masuk ruang kelas</a>
        </div>
    </div>
    <figure class="hero-book">
        <div class="hero-art"><img src="{{ route('book.image', [\App\Models\BookVersion::MS60_EBOOK, 0]) }}" alt="Sampul MS60, Sepuluh menit sebelum cetak"></div>
        <figcaption><span>Sepuluh menit sebelum cetak</span><small>MS60 · Refactor Navigasi</small></figcaption>
    </figure>
</section>
<section class="home-features" aria-label="Bagian Molecular Seal">
    <article><h2>Buku interaktif</h2><p>Baca MS60 Refactor Navigasi dan klik pilihan langsung pada gambar. Mulai dari sampul, lalu pilih Seri A atau Seri B.</p></article>
    <article><h2>Kelas dan tugas</h2><p>Guru memberi satu kasus per tugas. Siswa bergabung dengan kode kelas dan mengikuti jejak jawaban pertama.</p></article>
    <article><h2>AR opsional</h2><p>Dua gambar referensi marker Unity tersedia sebagai edisi prototipe di pembaca buku.</p></article>
</section>
@endsection

@extends('layouts.app')
@section('title', 'Tutorial')

@section('content')
<header class="page-title"><p class="eyebrow">Panduan pembaca</p><h1>Cara menggunakan buku</h1></header>
<div class="stack reading-width">
    <section class="panel note"><h2>Ikuti pilihan halaman</h2><p>Pilih Seri A atau Seri B pada halaman 3. Klik pilihan pada gambar dan catat jawaban pertama. Di Daftar Jejak halaman 32, lanjutkan dari kotak pertama yang kosong. Setelah 10 jawaban wajib terisi, buka halaman 40 dan periksa lima kode bukti di halaman 51.</p></section>
    <section class="panel note"><h2>Kerjakan tugas kelas</h2><p>Masuk sebagai siswa, gabung dengan kode dari guru, lalu buka tugas. Pilihan pertama tiap soal disimpan. Lengkapi soal wajib sesuai edisi tugas, lalu kirim hasil.</p></section>
    <section class="panel note"><h2>Tampilkan gambar untuk AR</h2><p>Untuk pengamatan AR opsional, pilih edisi <strong>Marker Unity · prototipe</strong> dan buka halaman 5 atau 11. Tombol <strong>Gambar saja</strong> menampilkan sumber gambar yang tersedia untuk uji dengan Unity.</p></section>
    <div class="actions"><a class="button primary" href="{{ route('book.index') }}">Buka e-book</a></div>
</div>
@endsection

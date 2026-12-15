@extends('layouts.app')
@section('title', 'Tutorial')

@section('content')
@php
    $ebookSlug = \App\Models\BookVersion::MS60_EBOOK;
    $keyPages = [
        ['num' => 0,  'label' => 'Sampul',      'note' => 'Mulai cerita'],
        ['num' => 3,  'label' => 'Halaman 3',   'note' => 'Pilih Seri A / B'],
        ['num' => 5,  'label' => 'Halaman 5',   'note' => 'Kuis Q01 · AR AN01'],
        ['num' => 32, 'label' => 'Halaman 32',  'note' => 'Daftar Jejak'],
        ['num' => 40, 'label' => 'Halaman 40',  'note' => 'Gerbang Hasil'],
        ['num' => 51, 'label' => 'Halaman 51',  'note' => 'Lima Kode Bukti'],
    ];
    $arMap = [
        ['page' => 5,  'code' => 'AN01', 'title' => 'Luka Pembuluh & Aliran Awal',       'mode' => 'Observasi · Q01'],
        ['page' => 7,  'code' => 'AN03', 'title' => 'Aktivasi Permukaan Kontak',         'mode' => 'Pra & Ulasan · Q10'],
        ['page' => 9,  'code' => 'AN04', 'title' => 'Sinyal Faktor Jaringan',            'mode' => 'Pra & Ulasan · Q12'],
        ['page' => 11, 'code' => 'AN02', 'title' => 'Kontak Awal Trombosit',             'mode' => 'Observasi · Q16'],
        ['page' => 19, 'code' => 'AN05', 'title' => 'Dua Jalur, Satu Titik Temu',        'mode' => 'Pra & Ulasan · Q07'],
        ['page' => 21, 'code' => 'AN06', 'title' => 'Perakitan Kompleks Protrombinase',  'mode' => 'Pra & Ulasan · Q09'],
        ['page' => 25, 'code' => 'AN07', 'title' => 'Pembentukan Jaring Fibrin (Netral)','mode' => 'Kuis · Q08'],
        ['page' => 37, 'code' => 'AN07', 'title' => 'Stabilisasi Ikatan Silang XIIIa',   'mode' => 'Materi lanjutan'],
        ['page' => 39, 'code' => 'AN08', 'title' => 'Fibrinolisis & Penguraian Bekuan',  'mode' => 'Glosarium'],
    ];
@endphp

<header class="page-title split">
    <div>
        <p class="eyebrow">Panduan Interaktif · MS60</p>
        <h1>Cara menggunakan Molecular Seal</h1>
        <p>Pilih topik di bawah untuk mempelajari alur cerita bercabang, Daftar Jejak, tugas kelas, dan cara memakai penanda AR 3D.</p>
    </div>
    <div class="actions">
        <a class="button primary" href="{{ route('book.index') }}">Buka E-book</a>
        <a class="button" href="{{ auth()->check() ? route('portal') : route('login') }}">Ruang kelas</a>
    </div>
</header>

<section class="panel stack" aria-label="Panduan langkah demi langkah">
    <div class="tut-tabs" role="tablist" aria-label="Kategori panduan">
        <button type="button" class="tut-tab is-active" role="tab" aria-selected="true" data-tut-tab="reading">
            <span>01 · Pembaca</span>
            <strong>Alur Membaca Buku</strong>
        </button>
        <button type="button" class="tut-tab" role="tab" aria-selected="false" data-tut-tab="track">
            <span>02 · Navigasi</span>
            <strong>Jejak &amp; Kode Bukti</strong>
        </button>
        <button type="button" class="tut-tab" role="tab" aria-selected="false" data-tut-tab="classroom">
            <span>03 · Portal</span>
            <strong>Tugas Kelas &amp; Nilai</strong>
        </button>
        <button type="button" class="tut-tab" role="tab" aria-selected="false" data-tut-tab="ar">
            <span>04 · 3D AR</span>
            <strong>9 Penanda AR (AN01-AN08)</strong>
        </button>
    </div>

    <div class="stack" data-tut-panel="reading">
        <div class="tut-steps">
            <article class="tut-step">
                <span class="tut-step-num">1</span>
                <h3>Mulai &amp; Pilih Seri (Hlm. 3)</h3>
                <p class="muted">Buka Sampul, ikuti prolog meja redaksi, lalu pada <strong>halaman 3</strong> pilih <strong>Seri A</strong> (Kasus 1) atau <strong>Seri B</strong> (Kasus 2) sesuai minat atau instruksi pengajar.</p>
            </article>
            <article class="tut-step">
                <span class="tut-step-num">2</span>
                <h3>Klik Langsung pada Gambar</h3>
                <p class="muted">Setiap kotak pilihan (A, B, C) dan tombol tautan pada halaman E-book bisa diklik langsung. Halaman berganti mulus tanpa mengembalikan posisi scroll ke atas.</p>
            </article>
            <article class="tut-step">
                <span class="tut-step-num">3</span>
                <h3>Catat Pilihan Pertama</h3>
                <p class="muted">Baik di buku cetak maupun mode tugas kelas, <strong>pilihan pertama</strong> tiap soal wajib menentukan skor akhir dan ending cerita yang Anda dapatkan.</p>
            </article>
        </div>
        <div class="notice">
            <strong>Tips cepat:</strong> Gunakan dropdown <strong>Halaman</strong> di bagian atas E-book untuk melompat langsung ke nomor halaman mana saja atau membuka salah satu dari 9 halaman AR yang ditandai titik burgundy.
        </div>
    </div>

    <div class="stack" data-tut-panel="track" hidden>
        <div class="tut-flow">
            <article class="tut-flow-node">
                <span class="eyebrow">Langkah 1</span>
                <h3>Jawab 10 Soal Wajib</h3>
                <p class="muted">Ikuti rangkaian kuis pada seri yang Anda pilih. Setiap halaman jawaban memberi umpan balik klinis singkat.</p>
            </article>
            <article class="tut-flow-node">
                <span class="eyebrow">Langkah 2 · Hlm. 32</span>
                <h3>Cek Daftar Jejak</h3>
                <p class="muted">Kapan pun tersesat atau ingin melanjutkan, buka <strong>halaman 32</strong> lalu lanjutkan dari kotak pertama yang masih kosong.</p>
            </article>
            <article class="tut-flow-node is-ar">
                <span class="eyebrow">Langkah 3 · Hlm. 40</span>
                <h3>Gerbang Hasil</h3>
                <p class="muted">Setelah seluruh 10 soal wajib terisi, buka <strong>halaman 40</strong> untuk memeriksa total skor dan menentukan halaman Ending.</p>
            </article>
            <article class="tut-flow-node">
                <span class="eyebrow">Langkah 4 · Hlm. 51</span>
                <h3>Lima Kode Bukti</h3>
                <p class="muted">Cocokkan lima kode bukti di <strong>halaman 51</strong> dan baca ringkasan pembahasan cetak di <strong>halaman 46</strong>.</p>
            </article>
        </div>
    </div>

    <div class="stack" data-tut-panel="classroom" hidden>
        <div class="tut-steps">
            <article class="tut-step">
                <span class="tut-step-num">S</span>
                <h3>Mahasiswa / Siswa</h3>
                <p class="muted">Masuk akun siswa, masukkan <strong>kode kelas</strong> dari guru pada panel <em>Gabung kelas</em>, lalu klik <strong>Mulai</strong>. Pilihan pertama tiap soal wajib otomatis direkam dan dinilai resmi oleh server.</p>
            </article>
            <article class="tut-step">
                <span class="tut-step-num">T</span>
                <h3>Tamu lewat Unity</h3>
                <p class="muted">Pengguna aplikasi Unity juga dapat bergabung ke kelas memakai kode kelas sebagai <strong>Tamu (Anonim)</strong>. Progres tersimpan di perangkat dan tersinkron saat koneksi pulih.</p>
            </article>
            <article class="tut-step">
                <span class="tut-step-num">G</span>
                <h3>Pengajar / Guru</h3>
                <p class="muted">Buat kelas, salin kode kelas untuk dibagikan, atur penugasan per kasus &amp; batas percobaan, lalu pantau nilai, durasi, serta soal yang paling sering salah pada halaman <strong>Lihat hasil</strong>.</p>
            </article>
        </div>
    </div>

    <div class="stack" data-tut-panel="ar" hidden>
        <p class="muted">Sembilan halaman MS60 memiliki penanda AR 3D opsional. Pada soal kuis, aplikasi Unity memutar tahap <strong>Pra</strong> terlebih dahulu agar petunjuk tidak membocorkan kunci, lalu membuka tahap <strong>Ulasan</strong> setelah jawaban dikunci. Gunakan tombol <strong>Gambar saja</strong> di E-book saat memindai layar dengan Unity.</p>
        <div class="tut-ar-grid">
            @foreach($arMap as $ar)
                <a class="tut-ar-card" href="{{ route('book.show', [$ebookSlug, $ar['page']]) }}">
                    <div class="split">
                        <span class="ar-pill"><b>AR</b> · {{ $ar['code'] }}</span>
                        <small>Hlm. {{ $ar['page'] }}</small>
                    </div>
                    <strong>{{ $ar['title'] }}</strong>
                    <small class="muted">{{ $ar['mode'] }}</small>
                </a>
            @endforeach
        </div>
    </div>
</section>

<section class="panel stack" aria-label="Halaman penting buku">
    <div class="split">
        <div>
            <p class="eyebrow">Akses Langsung</p>
            <h2>Halaman Kunci E-book MS60</h2>
        </div>
        <a class="button small" href="{{ route('book.index') }}">Lihat semua 60 halaman &rarr;</a>
    </div>
    <div class="tut-keypages">
        @foreach($keyPages as $kp)
            <a class="tut-keypage" href="{{ route('book.show', [$ebookSlug, $kp['num']]) }}">
                <img src="{{ route('book.image', [$ebookSlug, $kp['num']]) }}" alt="{{ $kp['label'] }} - {{ $kp['note'] }}" loading="lazy">
                <strong>{{ $kp['label'] }}</strong>
                <small class="muted">{{ $kp['note'] }}</small>
            </a>
        @endforeach
    </div>
</section>

<section class="panel stack compact" aria-label="Pertanyaan umum">
    <h2>Pertanyaan yang Sering Ditanyakan</h2>
    <details class="accordion">
        <summary class="answer-summary">Apakah saya bisa menyelesaikan buku tanpa aplikasi AR Unity?</summary>
        <div class="answer-body"><p class="muted">Bisa. Seluruh kuis, diagram 2D, cerita bercabang, dan pembahasan dapat diikuti 100% langsung di E-book web maupun buku cetak. Model 3D AR bersifat pelengkap visualisasi.</p></div>
    </details>
    <details class="accordion">
        <summary class="answer-summary">Mengapa jawaban pada tugas kelas tidak berubah setelah saya klik pilihan lain?</summary>
        <div class="answer-body"><p class="muted">Untuk menjaga keadilan penilaian, sistem mencatat <strong>pilihan pertama</strong> tiap soal wajib sebagai jawaban resmi. Anda tetap bebas mengeksplorasi halaman cabang lain untuk belajar.</p></div>
    </details>
    <details class="accordion">
        <summary class="answer-summary">Di mana saya bisa menonton animasi 3D tanpa memasang Unity?</summary>
        <div class="answer-body"><p class="muted">Anda dapat memutar seluruh 8 video animasi 3D (AN01-AN08) langsung dari bagian <a href="{{ route('home') }}#animasi-3d">Animasi 3D Interaktif di Beranda</a>.</p></div>
    </details>
</section>
@endsection

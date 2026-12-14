@extends('layouts.app')

@section('content')
@php
    $ebookSlug = \App\Models\BookVersion::MS60_EBOOK;
    $carouselPages = [
        ['num' => 0,  'badge' => 'Sampul · MS60',     'title' => 'Sepuluh menit sebelum cetak',   'sub' => 'MS60 · Refactor Navigasi'],
        ['num' => 1,  'badge' => 'Halaman 1',         'title' => 'Dua map di meja redaksi',       'sub' => 'Pengantar cerita bercabang'],
        ['num' => 5,  'badge' => 'Halaman 5 · Q01',   'title' => 'Luka Kecil, Respons Besar',     'sub' => 'Kuis utama & AR AN01'],
        ['num' => 7,  'badge' => 'Halaman 7 · Q10',   'title' => 'Permukaan Kontak',              'sub' => 'Seri A · Aktivasi kontak (AN03)'],
        ['num' => 11, 'badge' => 'Halaman 11 · Q16',  'title' => 'Komponen pada Kontak Awal',     'sub' => 'Adhesi trombosit & AR AN02'],
        ['num' => 25, 'badge' => 'Halaman 25 · Q08',  'title' => 'Jaring yang Semakin Stabil',    'sub' => 'Stabilisasi fibrin (AN07)'],
    ];

    $arShowcase = [
        ['id' => 'AN01', 'page' => 'Hlm. 5 · Q01',       'title' => 'Luka Pembuluh & Aliran Awal',       'mode' => 'Observasi',            'img' => 'images/ar/an01.png', 'desc' => 'Penampang dinding pembuluh darah dengan celah luka endotel dan aliran eritrosit sebelum sumbat terbentuk.'],
        ['id' => 'AN02', 'page' => 'Hlm. 11 · Q16',      'title' => 'Kontak Awal Trombosit',             'mode' => 'Observasi',            'img' => 'images/ar/an02.png', 'desc' => 'Pengamatan antarmuka trombosit pada kolagen subendotel tanpa membocorkan jembatan vWF sebelum ulasan.'],
        ['id' => 'AN03', 'page' => 'Hlm. 7 · Q10',       'title' => 'Aktivasi Permukaan Kontak',         'mode' => 'Pra & Ulasan',         'img' => 'images/ar/an03.png', 'desc' => 'Token faktor kontak mendekati permukaan uji (Pra 1–84) lalu berubah aktif secara berurutan pada mode Ulasan.'],
        ['id' => 'AN04', 'page' => 'Hlm. 9 · Q12',       'title' => 'Sinyal Faktor Jaringan di Membran', 'mode' => 'Pra & Ulasan',         'img' => 'images/ar/an04.png', 'desc' => 'Faktor jaringan (TF) tertanam pada dwilapis membran menanti pasangan VIIa saat ulasan dibuka.'],
        ['id' => 'AN05', 'page' => 'Hlm. 19 · Q07',      'title' => 'Dua Jalur, Satu Titik Temu',        'mode' => 'Pra & Ulasan',         'img' => 'images/ar/an05.png', 'desc' => 'Pertemuan kompleks IXa–VIIIa dan TF–VIIa menuju aktivasi faktor X → Xa pada jalur bersama.'],
        ['id' => 'AN06', 'page' => 'Hlm. 21 · Q09',      'title' => 'Perakitan Kompleks Protrombinase',  'mode' => 'Pra & Ulasan',         'img' => 'images/ar/an06.png', 'desc' => 'Xa, kofaktor Va, dan ion Ca²⁺ merakit kompleks di permukaan membran untuk mengubah protrombin menjadi trombin.'],
        ['id' => 'AN07', 'page' => 'Hlm. 25 & 37 · Q08', 'title' => 'Pembentukan & Ikatan Silang Fibrin','mode' => 'Netral & Materi',      'img' => 'images/ar/an07.png', 'desc' => 'Versi jaring netral untuk kuis h. 25, dan tahap stabilisasi ikatan silang oleh faktor XIIIa di h. 37.'],
        ['id' => 'AN08', 'page' => 'Hlm. 39 → 38',       'title' => 'Fibrinolisis & Penguraian Bekuan',  'mode' => 'Materi Glosarium',     'img' => 'images/ar/an08.png', 'desc' => 'Bidang irisan transparan membandingkan jaring fibrin utuh dan jaring yang diuraikan plasmin.'],
    ];

    $gdriveFolder = 'https://drive.google.com/drive/folders/1saxScUUyMUs2frUAHWCLRaMcys6NfvEl?usp=sharing';
    $gdriveEmbed  = 'https://drive.google.com/embeddedfolderview?id=1saxScUUyMUs2frUAHWCLRaMcys6NfvEl#grid';
@endphp

<section class="home-hero">
    <div class="hero-copy">
        <p class="eyebrow">Cerita-kuis hemostasis · Telkom University</p>
        <h1>Amati, pilih,<br>lalu ikuti ceritanya.</h1>
        <p>Ikuti pengamatan Nara tentang respons tubuh setelah pembuluh terluka. Pilihan di setiap halaman membawa Anda ke bukti, materi, model 3D AR, atau kuis berikutnya.</p>
        <div class="actions">
            <a href="{{ route('book.index') }}" class="button primary">Buka e-book</a>
            <a href="{{ auth()->check() ? route('portal') : route('login') }}" class="button">Masuk ruang kelas</a>
            <a href="#animasi-3d" class="button ghost">Lihat animasi 3D</a>
        </div>
    </div>

    <figure class="hero-book" data-book-carousel data-interval="2800">
        <div class="book-stage">
            <span class="book-spine" aria-hidden="true"></span>
            <div class="book-slides">
                @foreach($carouselPages as $idx => $p)
                    <a class="book-slide @if($idx === 0) is-active @endif"
                       href="{{ route('book.show', [$ebookSlug, $p['num']]) }}"
                       data-slide-index="{{ $idx }}"
                       data-title="{{ $p['title'] }}"
                       data-sub="{{ $p['sub'] }}"
                       data-badge="{{ $p['badge'] }}"
                       title="Buka {{ $p['title'] }} di e-book">
                        <img src="{{ route('book.image', [$ebookSlug, $p['num']]) }}"
                             alt="{{ $p['badge'] }} — {{ $p['title'] }}"
                             loading="{{ $idx === 0 ? 'eager' : 'lazy' }}">
                    </a>
                @endforeach
            </div>
            <span class="book-badge" data-carousel-badge>{{ $carouselPages[0]['badge'] }}</span>
            <div class="book-controls">
                <button type="button" class="book-nav" data-carousel-prev aria-label="Halaman sebelumnya">&lsaquo;</button>
                <button type="button" class="book-nav" data-carousel-next aria-label="Halaman berikutnya">&rsaquo;</button>
            </div>
        </div>
        <figcaption>
            <div class="book-caption-text">
                <span data-carousel-title>{{ $carouselPages[0]['title'] }}</span>
                <small data-carousel-sub>{{ $carouselPages[0]['sub'] }}</small>
            </div>
            <div class="book-dots" role="tablist" aria-label="Pilih pratinjau halaman">
                @foreach($carouselPages as $idx => $p)
                    <button type="button"
                            class="book-dot @if($idx === 0) is-active @endif"
                            data-carousel-dot="{{ $idx }}"
                            aria-label="Tampilkan {{ $p['badge'] }}"
                            aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"></button>
                @endforeach
            </div>
        </figcaption>
    </figure>
</section>

{{-- Editorial 4-Column Numbered Grid --}}
<section class="editorial-grid" aria-label="Fitur utama Molecular Seal">
    <article class="editorial-item">
        <span class="editorial-num">01</span>
        <h2>Buku Interaktif</h2>
        <p>Baca MS60 Refactor Navigasi dan klik pilihan langsung pada halaman. Mulai dari sampul, lalu telusuri Seri A atau Seri B.</p>
    </article>
    <article class="editorial-item">
        <span class="editorial-num">02</span>
        <h2>Kelas &amp; Tugas</h2>
        <p>Pengajar membuat kelas dan penugasan per kasus. Mahasiswa atau tamu bergabung memakai kode kelas dengan nilai resmi dari server.</p>
    </article>
    <article class="editorial-item">
        <span class="editorial-num">03</span>
        <h2>AR 3D Opsional</h2>
        <p>Sembilan penempatan model 3D (AN01–AN08) di Unity dengan pemisahan pra-jawab &amp; ulasan agar kunci tidak bocor sebelum menjawab.</p>
    </article>
    <article class="editorial-item">
        <span class="editorial-num">04</span>
        <h2>Offline &amp; REST API</h2>
        <p>Manifest kasus ringan berbasis ETag, aset lokal di build Unity, dan antrean sinkronisasi percobaan berbasis UUID saat koneksi pulih.</p>
    </article>
</section>

{{-- Interactive 3D Animation Showcase + Google Drive Video --}}
<section id="animasi-3d" class="panel showcase-section" aria-label="Pratinjau Animasi 3D">
    <div class="split">
        <div class="page-title">
            <p class="eyebrow">Aset 3D Hemostasis · AN01–AN08</p>
            <h2>Animasi 3D Interaktif</h2>
            <p>Pilih tahap di bawah untuk melihat lembar pratinjau 3D atau putar video lengkap dari Google Drive.</p>
        </div>
        <div class="actions">
            <button type="button" class="button primary small" data-toggle-gdrive>Tonton Video 3D (Google Drive)</button>
            <a href="{{ $gdriveFolder }}" target="_blank" rel="noopener noreferrer" class="button small">Buka Folder Drive &nearr;</a>
        </div>
    </div>

    <div class="ar-tabs" role="tablist" aria-label="Pilih animasi 3D">
        @foreach($arShowcase as $idx => $ar)
            <button type="button"
                    class="ar-tab @if($idx === 0) is-active @endif"
                    role="tab"
                    aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                    data-ar-tab="{{ $idx }}"
                    data-ar-id="{{ $ar['id'] }}"
                    data-ar-page="{{ $ar['page'] }}"
                    data-ar-title="{{ $ar['title'] }}"
                    data-ar-mode="{{ $ar['mode'] }}"
                    data-ar-desc="{{ $ar['desc'] }}"
                    data-ar-img="{{ asset($ar['img']) }}">
                <strong>{{ $ar['id'] }}</strong>
                <span>{{ $ar['page'] }}</span>
            </button>
        @endforeach
    </div>

    <div class="ar-stage-card">
        <div class="ar-stage-visual">
            <img src="{{ asset($arShowcase[0]['img']) }}" alt="{{ $arShowcase[0]['id'] }} — {{ $arShowcase[0]['title'] }}" data-ar-preview>
        </div>
        <div class="ar-stage-info">
            <div class="ar-meta-row">
                <span class="badge done" data-ar-badge-id>{{ $arShowcase[0]['id'] }} · {{ $arShowcase[0]['page'] }}</span>
                <span class="badge" data-ar-badge-mode>{{ $arShowcase[0]['mode'] }}</span>
            </div>
            <h3 data-ar-heading>{{ $arShowcase[0]['title'] }}</h3>
            <p class="muted" data-ar-copy>{{ $arShowcase[0]['desc'] }}</p>
            <p class="ar-hint"><small>Pada aplikasi Unity, animasi kuis memutar tahap <strong>Pra</strong> terlebih dahulu dan baru membuka tahap <strong>Ulasan</strong> sesudah pilihan dikunci.</small></p>
        </div>
    </div>

    <div class="gdrive-panel" data-gdrive-panel hidden>
        <div class="split gdrive-bar">
            <small><strong>Pemutar Video Google Drive</strong> — Streaming langsung dari Drive agar server VPS tetap ringan.</small>
            <button type="button" class="button small" data-toggle-gdrive>Tutup pemutar</button>
        </div>
        <div class="gdrive-frame-wrap">
            <iframe title="Folder Video Animasi 3D Molecular Seal" data-gdrive-src="{{ $gdriveEmbed }}" loading="lazy" allowfullscreen></iframe>
        </div>
    </div>
</section>

{{-- Tech Stack Section --}}
<section class="panel stack" aria-label="Tech Stack">
    <div class="page-title">
        <p class="eyebrow">Arsitektur Sistem</p>
        <h2>Tech Stack</h2>
        <p>Kombinasi backend web, REST API terautentikasi, aplikasi mobile AR, dan produksi aset 3D/2D.</p>
    </div>
    <div class="tech-grid">
        <div class="tech-group">
            <h3>Web &amp; REST API</h3>
            <div class="tech-pills">
                <span class="tech-pill">Laravel 12</span>
                <span class="tech-pill">PHP 8.2</span>
                <span class="tech-pill">Laravel Sanctum</span>
                <span class="tech-pill">Blade MVC</span>
                <span class="tech-pill">MariaDB / SQLite</span>
                <span class="tech-pill">REST JSON &amp; ETag</span>
            </div>
        </div>
        <div class="tech-group">
            <h3>Aplikasi Mobile &amp; AR</h3>
            <div class="tech-pills">
                <span class="tech-pill">Unity 6 (6000.3)</span>
                <span class="tech-pill">Vuforia Engine 11</span>
                <span class="tech-pill">C# Runtime</span>
                <span class="tech-pill">uGUI &amp; TMP Canvas</span>
                <span class="tech-pill">Android Keystore</span>
                <span class="tech-pill">Offline UUID Sync</span>
            </div>
        </div>
        <div class="tech-group">
            <h3>Aset &amp; Pengujian</h3>
            <div class="tech-pills">
                <span class="tech-pill">Blender 3D (FBX)</span>
                <span class="tech-pill">Master 2D SVG/PNG</span>
                <span class="tech-pill">PHPUnit</span>
                <span class="tech-pill">Postman &amp; Newman</span>
                <span class="tech-pill">GitHub &amp; VPS HTTPS</span>
            </div>
        </div>
    </div>
</section>

{{-- Developer Credits Section --}}
<section class="panel stack" aria-label="Tim Pengembang">
    <div class="split">
        <div class="page-title">
            <p class="eyebrow">Kredit &amp; Kolaborasi · Panitia OKKE</p>
            <h2>Tim Pengembang</h2>
            <p>Dikembangkan untuk proyek AR, PWI 2, dan PPBM di Telkom University.</p>
        </div>
        <div class="credit-logos">
            <img src="{{ asset('images/logo-telkom.png') }}" alt="Telkom University">
            <img src="{{ asset('images/logo-prodi.png') }}" alt="Logo Program Studi">
        </div>
    </div>
    <div class="credits-grid">
        <article class="credit-card">
            <span class="credit-role">Project Lead</span>
            <h3>Ravelio Genesaret Simanjuntak</h3>
            <p class="muted">Arsitektur sistem, integrasi Unity AR, portal web &amp; REST API Laravel.</p>
        </article>
        <article class="credit-card">
            <span class="credit-role">3D Lead</span>
            <h3>Damar Pradana &amp; Arya Maulana</h3>
            <p class="muted">Pemodelan, material, rig, dan animasi 3D hemostasis (AN01–AN08).</p>
        </article>
        <article class="credit-card">
            <span class="credit-role">2D Lead</span>
            <h3>Ryan Aqeel Shah</h3>
            <p class="muted">Ilustrasi skematis 2D master, tata letak buku cetak, segel, dan pita AR.</p>
        </article>
        <article class="credit-card">
            <span class="credit-role">Learning Materials</span>
            <h3>dr. Karina &amp; dr. Nur Hasanah, M.Biomed</h3>
            <p class="muted">Penyusunan dan peninjauan materi klinis hemostasis &amp; kaskade koagulasi.</p>
        </article>
    </div>
</section>
@endsection

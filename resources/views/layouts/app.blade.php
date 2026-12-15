<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Molecular Seal, buku cerita-kuis hemostasis dan portal belajar kelas.">
    <title>@yield('title', 'Beranda') · Molecular Seal</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-molecular-seal.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Newsreader:ital,opsz,wght@0,6..72,500;0,6..72,600;0,6..72,700;1,6..72,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('molecular.css') }}">
    <script defer src="{{ asset('qrcode.js') }}"></script>
    <script defer src="{{ asset('molecular.js') }}"></script>
</head>
<body>
<div class="vascular-backdrop" aria-hidden="true">
    <div class="vessel-side left">
        <svg class="v-layer v-wall" data-parallax="0.1" viewBox="0 0 300 1200" preserveAspectRatio="none">
            <defs>
                <linearGradient id="tealEnvL" x1="0" y1="0" x2="1" y2="0">
                    <stop offset="0%" stop-color="#215e57" stop-opacity="0.15"/>
                    <stop offset="60%" stop-color="#215e57" stop-opacity="0.05"/>
                    <stop offset="100%" stop-color="#215e57" stop-opacity="0"/>
                </linearGradient>
                <radialGradient id="rbcBurg" cx="35%" cy="33%" r="67%">
                    <stop offset="0%" stop-color="#cc7871"/>
                    <stop offset="56%" stop-color="#96423c"/>
                    <stop offset="100%" stop-color="#652622"/>
                </radialGradient>
            </defs>
            <path d="M0,0 L180,0 C220,240 105,460 170,700 C225,880 120,1040 180,1200 L0,1200 Z" fill="url(#tealEnvL)"/>
            <path d="M128,0 C168,240 62,460 124,700 C172,880 78,1040 132,1200" fill="none" stroke="#215e57" stroke-opacity="0.20" stroke-width="1"/>
            <path d="M84,0 C120,250 32,460 88,710 C128,890 48,1050 94,1200" fill="none" stroke="#8f3e39" stroke-opacity="0.18" stroke-width="1" stroke-dasharray="4 7"/>
        </svg>
        <svg class="v-layer v-bg" data-parallax="0.18" viewBox="0 0 300 1200" preserveAspectRatio="xMinYMin slice" overflow="visible">
            <ellipse cx="145" cy="195" rx="19" ry="12" fill="url(#rbcBurg)" transform="rotate(-20 145 195)"/>
            <ellipse cx="96" cy="540" rx="21" ry="13.5" fill="url(#rbcBurg)" transform="rotate(14 96 540)"/>
            <ellipse cx="152" cy="900" rx="20" ry="13" fill="url(#rbcBurg)" transform="rotate(-12 152 900)"/>
        </svg>
        <svg class="v-layer v-mid" data-parallax="0.34" viewBox="0 0 300 1200" preserveAspectRatio="xMinYMin slice" overflow="visible">
            <g class="sway" transform="translate(96,265) rotate(-14)">
                <ellipse rx="27" ry="18" fill="url(#rbcBurg)"/>
                <ellipse rx="12.5" ry="7" fill="#521d19" opacity="0.4"/>
            </g>
            <g class="sway s2" transform="translate(148,455)">
                <path d="M0,-8 L2.5,-2.5 L8.5,-1.5 L3.5,2 L5.5,8 L0,4.5 L-5.5,7.5 L-3.5,1.5 L-8.5,-2 L-2.5,-2.5 Z" fill="#b88c34" opacity="0.62"/>
            </g>
            <g class="sway s3" transform="translate(118,655) rotate(22)">
                <ellipse rx="25" ry="16.5" fill="url(#rbcBurg)"/>
                <ellipse rx="11.5" ry="6.5" fill="#521d19" opacity="0.4"/>
            </g>
            <g class="sway" transform="translate(94,985) rotate(-18)">
                <ellipse rx="26" ry="17" fill="url(#rbcBurg)"/>
                <ellipse rx="12" ry="7" fill="#521d19" opacity="0.4"/>
            </g>
        </svg>
        <svg class="v-layer v-fg" data-parallax="0.52" viewBox="0 0 300 1200" preserveAspectRatio="xMinYMin slice" overflow="visible">
            <ellipse cx="82" cy="425" rx="34" ry="22" fill="url(#rbcBurg)" transform="rotate(16 82 425)"/>
            <ellipse cx="86" cy="845" rx="36" ry="23" fill="url(#rbcBurg)" transform="rotate(-22 86 845)"/>
        </svg>
    </div>
    <div class="vessel-side right">
        <svg class="v-layer v-wall" data-parallax="0.11" viewBox="0 0 300 1200" preserveAspectRatio="none">
            <defs>
                <linearGradient id="tealEnvR" x1="1" y1="0" x2="0" y2="0">
                    <stop offset="0%" stop-color="#215e57" stop-opacity="0.15"/>
                    <stop offset="60%" stop-color="#215e57" stop-opacity="0.05"/>
                    <stop offset="100%" stop-color="#215e57" stop-opacity="0"/>
                </linearGradient>
            </defs>
            <path d="M300,0 L120,0 C80,250 190,465 125,705 C70,885 180,1050 115,1200 L300,1200 Z" fill="url(#tealEnvR)"/>
            <path d="M172,0 C132,250 232,465 170,705 C120,885 218,1050 162,1200" fill="none" stroke="#215e57" stroke-opacity="0.20" stroke-width="1"/>
            <path d="M214,0 C178,255 266,470 212,715 C168,895 250,1055 204,1200" fill="none" stroke="#8f3e39" stroke-opacity="0.18" stroke-width="1" stroke-dasharray="4 7"/>
        </svg>
        <svg class="v-layer v-bg" data-parallax="0.19" viewBox="0 0 300 1200" preserveAspectRatio="xMaxYMin slice" overflow="visible">
            <ellipse cx="155" cy="220" rx="19" ry="12" fill="url(#rbcBurg)" transform="rotate(18 155 220)"/>
            <ellipse cx="196" cy="610" rx="20" ry="13" fill="url(#rbcBurg)" transform="rotate(-14 196 610)"/>
            <ellipse cx="162" cy="960" rx="19" ry="12" fill="url(#rbcBurg)" transform="rotate(12 162 960)"/>
        </svg>
        <svg class="v-layer v-mid" data-parallax="0.36" viewBox="0 0 300 1200" preserveAspectRatio="xMaxYMin slice" overflow="visible">
            <g class="sway s3" transform="translate(204,310) rotate(18)">
                <ellipse rx="27" ry="18" fill="url(#rbcBurg)"/>
                <ellipse rx="12.5" ry="7" fill="#521d19" opacity="0.4"/>
            </g>
            <g class="sway s2" transform="translate(158,545)">
                <path d="M0,-8 L2.5,-2.5 L8.5,-1.5 L3.5,2 L5.5,8 L0,4.5 L-5.5,7.5 L-3.5,1.5 L-8.5,-2 L-2.5,-2.5 Z" fill="#b88c34" opacity="0.62"/>
            </g>
            <g class="sway" transform="translate(192,765) rotate(-18)">
                <ellipse rx="25" ry="16.5" fill="url(#rbcBurg)"/>
                <ellipse rx="11.5" ry="6.5" fill="#521d19" opacity="0.4"/>
            </g>
        </svg>
        <svg class="v-layer v-fg" data-parallax="0.54" viewBox="0 0 300 1200" preserveAspectRatio="xMaxYMin slice" overflow="visible">
            <ellipse cx="214" cy="560" rx="35" ry="23" fill="url(#rbcBurg)" transform="rotate(-16 214 560)"/>
            <ellipse cx="208" cy="990" rx="33" ry="21" fill="url(#rbcBurg)" transform="rotate(20 208 990)"/>
        </svg>
    </div>
</div>
<header class="site-header">
    <div class="wrap masthead">
        <a class="brand" href="{{ route('home') }}">
            <img class="brand-mark-img" src="{{ asset('images/logo-molecular-seal.png') }}" alt="Logo Molecular Seal">
            <span><strong>Molecular Seal</strong><small>Buku interaktif &amp; portal hemostasis</small></span>
        </a>
        <div class="header-right">
            <nav class="navigation" aria-label="Navigasi utama">
                <a href="{{ route('book.index') }}" @if(request()->routeIs('book.*')) aria-current="page" @endif>E-book</a>
                <a href="{{ route('tutorial') }}" @if(request()->routeIs('tutorial')) aria-current="page" @endif>Tutorial</a>
                <a href="{{ route('app.show') }}" @if(request()->routeIs('app.*')) aria-current="page" @endif>Unduh App</a>
                @can('manage', \App\Models\PublicCatalogCase::class)
                    <a href="{{ route('practice.index') }}" @if(request()->routeIs('practice.*')) aria-current="page" @endif>Latihan publik</a>
                @endcan
                @auth
                    @if(auth()->user()->role === 'editor')
                        <a href="{{ route('editor.app.index') }}" @if(request()->routeIs('editor.app.*')) aria-current="page" @endif>Kelola APK</a>
                    @endif
                    <a href="{{ route('portal') }}" @if(request()->routeIs('portal','editor.index','editor.show','assignments.results','attempt.*')) aria-current="page" @endif>{{ auth()->user()->role === 'editor' ? 'Konten' : 'Ruang kelas' }}</a>
                    <form action="{{ route('logout') }}" method="post">@csrf<button class="button small" type="submit">Keluar</button></form>
                @else
                    <a class="button small" href="{{ route('login') }}">Masuk</a>
                @endauth
            </nav>
            <div class="inst-logos" aria-label="Telkom University dan Program Studi">
                <img src="{{ asset('images/logo-telkom.png') }}" alt="Telkom University" title="Telkom University">
                <img src="{{ asset('images/logo-prodi.png') }}" alt="Logo Program Studi" title="Program Studi">
            </div>
        </div>
    </div>
</header>
<main class="wrap main" id="main">
    @if(session('status'))
        <p class="notice" role="status">{{ session('status') }}</p>
    @endif
    @if($errors->any())
        <div class="notice error" role="alert">
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>
<footer class="site-footer">
    <div class="wrap footer-inner">
        <div class="footer-brand">
            <img class="brand-mark-img" src="{{ asset('images/logo-molecular-seal.png') }}" alt="Logo Molecular Seal">
            <div class="footer-logos">
                <img src="{{ asset('images/logo-telkom.png') }}" alt="Telkom University">
                <img src="{{ asset('images/logo-prodi.png') }}" alt="Logo Program Studi">
            </div>
            <div>
                <strong>Molecular Seal</strong>
                <p>Buku cerita-kuis interaktif &amp; portal pembelajaran hemostasis · Telkom University</p>
            </div>
        </div>
        <div class="footer-meta">
            <span>Project AR · PWI 2 · PPBM · By Panitia OKKE · <button type="button" class="link-button" data-open-dialog="about-architecture">Arsitektur sistem</button></span>
            <span>&copy; {{ date('Y') }} Molecular Seal · MS60 Refactor Navigasi</span>
        </div>
    </div>
</footer>
<dialog id="about-architecture" class="modal-dialog">
    <div class="split modal-head">
        <div>
            <p class="eyebrow">Tentang Proyek</p>
            <h2>Arsitektur &amp; Teknologi</h2>
        </div>
        <form method="dialog"><button class="button small">Tutup</button></form>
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
            </div>
        </div>
    </div>
</dialog>
</body>
</html>

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Molecular Seal, buku cerita-kuis hemostasis dan portal belajar kelas.">
    <title>@yield('title', 'Beranda') · Molecular Seal</title>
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
        <svg class="v-layer v-bg" data-parallax="0.18" viewBox="0 0 300 1200">
            <ellipse cx="144" cy="185" rx="19" ry="12" fill="url(#rbcBurg)" transform="rotate(-20 144 185)"/>
            <ellipse cx="78" cy="540" rx="21" ry="13.5" fill="url(#rbcBurg)" transform="rotate(14 78 540)"/>
            <ellipse cx="150" cy="900" rx="20" ry="13" fill="url(#rbcBurg)" transform="rotate(-12 150 900)"/>
        </svg>
        <svg class="v-layer v-mid" data-parallax="0.34" viewBox="0 0 300 1200">
            <g class="sway" transform="translate(86,255) rotate(-14)">
                <ellipse rx="28" ry="18.5" fill="url(#rbcBurg)"/>
                <ellipse rx="13" ry="7.5" fill="#521d19" opacity="0.4"/>
            </g>
            <g class="sway s2" transform="translate(136,445)">
                <path d="M0,-8 L2.5,-2.5 L8.5,-1.5 L3.5,2 L5.5,8 L0,4.5 L-5.5,7.5 L-3.5,1.5 L-8.5,-2 L-2.5,-2.5 Z" fill="#b88c34" opacity="0.62"/>
            </g>
            <g class="sway s3" transform="translate(112,645) rotate(22)">
                <ellipse rx="26" ry="17" fill="url(#rbcBurg)"/>
                <ellipse rx="12" ry="7" fill="#521d19" opacity="0.4"/>
            </g>
            <g class="sway" transform="translate(74,985) rotate(-18)">
                <ellipse rx="27" ry="18" fill="url(#rbcBurg)"/>
                <ellipse rx="12.5" ry="7" fill="#521d19" opacity="0.4"/>
            </g>
        </svg>
        <svg class="v-layer v-fg" data-parallax="0.54" viewBox="0 0 300 1200">
            <ellipse cx="38" cy="415" rx="38" ry="25" fill="url(#rbcBurg)" transform="rotate(16 38 415)"/>
            <ellipse cx="50" cy="845" rx="40" ry="26" fill="url(#rbcBurg)" transform="rotate(-22 50 845)"/>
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
        <svg class="v-layer v-mid" data-parallax="0.36" viewBox="0 0 300 1200">
            <g class="sway s3" transform="translate(210,310) rotate(18)">
                <ellipse rx="28" ry="18.5" fill="url(#rbcBurg)"/>
                <ellipse rx="13" ry="7.5" fill="#521d19" opacity="0.4"/>
            </g>
            <g class="sway s2" transform="translate(168,545)">
                <path d="M0,-8 L2.5,-2.5 L8.5,-1.5 L3.5,2 L5.5,8 L0,4.5 L-5.5,7.5 L-3.5,1.5 L-8.5,-2 L-2.5,-2.5 Z" fill="#b88c34" opacity="0.62"/>
            </g>
            <g class="sway" transform="translate(186,760) rotate(-18)">
                <ellipse rx="26" ry="17" fill="url(#rbcBurg)"/>
                <ellipse rx="12" ry="7" fill="#521d19" opacity="0.4"/>
            </g>
        </svg>
        <svg class="v-layer v-fg" data-parallax="0.56" viewBox="0 0 300 1200">
            <ellipse cx="256" cy="560" rx="40" ry="26" fill="url(#rbcBurg)" transform="rotate(-16 256 560)"/>
            <ellipse cx="242" cy="990" rx="36" ry="24" fill="url(#rbcBurg)" transform="rotate(20 242 990)"/>
        </svg>
    </div>
</div>
<aside class="stage-rail" data-stage-rail aria-hidden="true">
    <span class="stage-node is-active" data-tip="1 · Luka Endotel"></span>
    <span class="stage-node" data-tip="2 · Adhesi Trombosit"></span>
    <span class="stage-node" data-tip="3 · Kaskade Koagulasi"></span>
    <span class="stage-node" data-tip="4 · Stabilisasi Fibrin"></span>
</aside>
<header class="site-header">
    <div class="wrap masthead">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand-mark" aria-hidden="true">MS</span>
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
            <span>Project AR · PWI 2 · PPBM · By Panitia OKKE</span>
            <span>&copy; {{ date('Y') }} Molecular Seal · MS60 Refactor Navigasi</span>
        </div>
    </div>
</footer>
</body>
</html>

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Molecular Seal, buku cerita-kuis hemostasis dan portal belajar kelas.">
    <title>@yield('title', 'Beranda') · Molecular Seal</title>
    <link rel="stylesheet" href="{{ asset('molecular.css') }}">
    <script defer src="{{ asset('molecular.js') }}"></script>
</head>
<body>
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
                @can('manage', \App\Models\PublicCatalogCase::class)
                    <a href="{{ route('practice.index') }}">Latihan publik</a>
                @endcan
                @auth
                    <a href="{{ route('portal') }}" @if(request()->routeIs('portal','editor.*','assignments.results','attempt.*')) aria-current="page" @endif>{{ auth()->user()->role === 'editor' ? 'Konten' : 'Ruang kelas' }}</a>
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

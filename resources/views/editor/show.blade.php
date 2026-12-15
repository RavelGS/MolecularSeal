@extends('layouts.app')
@section('title', 'Tinjau edisi')

@section('content')
@php
    $arPages = [
        5  => ['code' => 'AN01', 'title' => 'Luka Pembuluh & Aliran Awal'],
        7  => ['code' => 'AN03', 'title' => 'Aktivasi Permukaan Kontak'],
        9  => ['code' => 'AN04', 'title' => 'Sinyal Faktor Jaringan'],
        11 => ['code' => 'AN02', 'title' => 'Kontak Awal Trombosit'],
        19 => ['code' => 'AN05', 'title' => 'Dua Jalur, Satu Titik Temu'],
        21 => ['code' => 'AN06', 'title' => 'Kompleks Protrombinase'],
        25 => ['code' => 'AN07', 'title' => 'Pembentukan Fibrin (Netral)'],
        37 => ['code' => 'AN07', 'title' => 'Stabilisasi Ikatan Silang XIIIa'],
        39 => ['code' => 'AN08', 'title' => 'Fibrinolisis & Penguraian'],
    ];
    $availableAr = collect($arPages)->filter(fn ($info, $pg) => $numbers->contains($pg));
    $currentAr = $arPages[$page->number] ?? null;
@endphp

<header class="page-title split">
    <div>
        <p class="eyebrow">{{ $version->status === 'draft' ? 'Draf edisi' : 'Edisi terbit' }}</p>
        <h1>{{ $version->title }}</h1>
        <p>Halaman {{ $page->number === 0 ? 'Sampul' : $page->number }} · {{ $page->title }}</p>
    </div>
    <a class="button small" href="{{ route('editor.index') }}">&larr; Daftar edisi</a>
</header>

<div class="room-grid">
    <div class="reader stack">
        <div class="split reader-toolbar">
            <div class="field-group">
                <span class="field-label">Halaman</span>
                <div class="grid-select" data-grid-select>
                    <button type="button" class="grid-trigger" data-grid-trigger aria-expanded="false" aria-haspopup="true">
                        <span class="grid-trigger-label">
                            {{ $page->number === 0 ? 'Sampul' : 'Halaman '.$page->number }}
                            @if($currentAr)
                                <span class="ar-pill"><b>AR</b> · {{ $currentAr['code'] }}</span>
                            @endif
                        </span>
                        <svg class="caret" width="16" height="16" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </button>
                    <div class="grid-popover" role="region" aria-label="Pilih halaman edisi">
                        @if($availableAr->isNotEmpty())
                            <div class="ar-quick-box">
                                <div class="ar-quick-title"><span>Pintasan AR 3D</span><span>{{ $availableAr->count() }} penanda</span></div>
                                <div class="ar-chips">
                                    @foreach($availableAr as $pg => $info)
                                        <a href="{{ route('editor.show', [$version, $pg]) }}"
                                           class="ar-chip-btn @if($pg === $page->number) is-selected @endif"
                                           title="{{ $info['code'] }} · {{ $info['title'] }}"><i></i>Hlm {{ $pg }} · {{ $info['code'] }}</a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        <div class="page-grid-wrap">
                            <div class="page-grid">
                                @foreach($numbers as $num)
                                    @php $itemAr = $arPages[$num] ?? null; @endphp
                                    <a href="{{ route('editor.show', [$version, $num]) }}"
                                       class="pg-cell @if($num === 0) is-cover @endif @if($itemAr) is-ar @endif @if($num === $page->number) is-selected @endif">
                                        {{ $num === 0 ? 'Sampul' : $num }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @if($page->links)
                <label class="check" style="margin-top:16px;">
                    <input type="checkbox" data-hotspot-toggle> Preview area klik ({{ count($page->links) }})
                </label>
            @endif
        </div>

        @include('book.sheet', ['hotspots' => [], 'previewHotspots' => $page->links])
    </div>

    <div class="stack">
        @if($version->status === 'draft')
            <form class="panel stack compact" action="{{ route('editor.upload', [$version, $page->number]) }}" method="post" enctype="multipart/form-data">
                @csrf
                <h2>Gambar halaman</h2>
                <label>PNG, JPG, atau WebP <input name="image" type="file" accept="image/png,image/jpeg,image/webp" required></label>
                <label class="check"><input type="checkbox" name="same_layout" value="1"> Tata letak dan nomor tujuan sama</label>
                @if($page->links)
                    <details class="accordion">
                        <summary>Koordinat area klik ({{ count($page->links) }})</summary>
                        <p class="muted">Format <code>[x, y, lebar, tinggi]</code> dalam skala 0-1 dari kiri atas.</p>
                        <ol style="font-size:.84rem; margin:6px 0;">@foreach($page->links as $link)<li>{{ $link[1] }}</li>@endforeach</ol>
                        <label>Koordinat JSON <textarea name="areas" rows="6" spellcheck="false">{{ old('areas', json_encode(array_map(fn ($link) => array_slice($link, 2), $page->links), JSON_PRETTY_PRINT)) }}</textarea></label>
                    </details>
                @endif
                <button class="button primary" type="submit">Simpan gambar asli</button>
            </form>
            <form class="panel stack compact" method="post" action="{{ route('editor.publish', $version) }}"
                  data-confirm="Terbitkan edisi {{ $version->title }}? Setelah terbit, edisi akan terkunci permanen dan bisa dipakai untuk tugas baru.">
                @csrf
                <h2>Terbitkan edisi</h2>
                <p class="muted">Setelah terbit, edisi ini terkunci dan dapat dipilih guru untuk tugas baru.</p>
                <button class="button" type="submit">Terbitkan edisi</button>
            </form>
        @else
            <section class="panel stack compact">
                <h2>Edisi terkunci</h2>
                <p class="muted">Edisi yang sudah terbit tidak dapat diubah langsung. Buat draf baru dari daftar edisi untuk mengganti gambar atau area klik.</p>
                <a class="button" href="{{ route('book.show', [$version, $page->number]) }}">Buka di E-book</a>
            </section>
        @endif
    </div>
</div>
@endsection

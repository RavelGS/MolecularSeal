@extends('layouts.app')
@section('title', 'E-book')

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
    $currentAr = $arPages[$number] ?? null;
@endphp
<div class="stack" data-async-reader>
<header class="page-title">
    <div class="split">
        <p class="eyebrow">{{ $version->title }}</p>
        @if($currentAr)
            <span class="ar-pill"><b>AR</b> · {{ $currentAr['code'] }} · {{ $currentAr['title'] }}</span>
        @endif
    </div>
    <h1>E-book Molecular Seal</h1>
    <p>{{ $version->assignable || isset($version->catalog['reader_entry']) ? 'Klik pilihan atau tautan pada gambar untuk membuka halaman tujuan.' : 'Gambar referensi target Unity tersedia pada halaman 5 dan 11.' }}</p>
</header>
<section class="reader stack">
    <div class="split reader-controls reader-toolbar">
        <div class="actions">
            <label>Edisi
                <select data-go class="ms-native-select">
                    @foreach($versions as $item)
                        <option value="{{ route('book.show', [$item, $item->catalog['reader_entry'] ?? 5]) }}" @selected($item->id === $version->id)>{{ $item->title }}</option>
                    @endforeach
                </select>
            </label>
            <div class="field-group">
                <span class="field-label">Halaman</span>
                <div class="grid-select" data-grid-select>
                    <button type="button" class="grid-trigger" data-grid-trigger aria-expanded="false" aria-haspopup="true">
                        <span class="grid-trigger-label">
                            @if(!$numbers->contains($number))
                                {{ $number }} · belum tersedia
                            @elseif($number === 0)
                                Sampul
                            @else
                                Halaman {{ $number }}
                            @endif
                            @if($currentAr)
                                <span class="ar-pill"><b>AR</b> · {{ $currentAr['code'] }}</span>
                            @endif
                        </span>
                        <svg class="caret" width="16" height="16" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </button>
                    <div class="grid-popover" role="region" aria-label="Pilih halaman e-book">
                        @if($availableAr->isNotEmpty())
                            <div class="ar-quick-box">
                                <div class="ar-quick-title">
                                    <span>Pintasan Halaman AR 3D</span>
                                    <span>{{ $availableAr->count() }} penanda</span>
                                </div>
                                <div class="ar-chips">
                                    @foreach($availableAr as $pg => $info)
                                        <a href="{{ route('book.show', [$version, $pg]) }}"
                                           class="ar-chip-btn @if($pg === $number) is-selected @endif"
                                           title="{{ $info['code'] }} · {{ $info['title'] }}">
                                            <i></i>Hlm {{ $pg }} · {{ $info['code'] }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        <div class="page-grid-wrap">
                            <div class="page-grid">
                                @foreach($numbers as $item)
                                    @php $itemAr = $arPages[$item] ?? null; @endphp
                                    <a href="{{ route('book.show', [$version, $item]) }}"
                                       class="pg-cell @if($item === 0) is-cover @endif @if($itemAr) is-ar @endif @if($item === $number) is-selected @endif"
                                       @if($itemAr) title="Halaman AR: {{ $itemAr['code'] }} · {{ $itemAr['title'] }}" @endif>
                                        {{ $item === 0 ? 'Sampul' : $item }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @if($page)<button class="button" type="button" data-open-dialog="image-only">Gambar saja</button>@endif
    </div>
    @if($page)
        @include('book.sheet', ['hotspots' => $page->links])
        <dialog id="image-only" class="image-dialog">
            <div class="split"><h2>Halaman {{ $number }}</h2><form method="dialog"><button class="button small">Tutup</button></form></div>
            @include('book.sheet', ['hotspots' => []])
        </dialog>
    @else
        <section class="panel stack"><h2>Halaman {{ $number }}</h2><p>Gambar halaman tujuan belum tersedia untuk edisi ini.</p>
            <div class="actions"><a class="button" href="{{ route('book.show', [$version, 5]) }}">Ke halaman 5</a><a class="button" href="{{ route('book.show', [$version, 11]) }}">Ke halaman 11</a></div>
        </section>
    @endif
</section>
</div>
@endsection

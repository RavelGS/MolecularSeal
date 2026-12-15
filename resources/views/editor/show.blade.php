@extends('layouts.app')
@section('title', 'Editor halaman')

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
    $statusLabel = match ($version->status) {
        'published' => 'Edisi terbit',
        'hidden' => 'Disembunyikan',
        default => 'Draf edisi',
    };
    $nextSuggestedNumber = ($numbers->max() ?? 0) + 1;
    [$left, $top, $frameW, $frameH] = $page->frame ?? [0, 0, 1, 1];
@endphp

<header class="page-title split">
    <div>
        <p class="eyebrow">{{ $statusLabel }}</p>
        <h1>{{ $version->title }}</h1>
        <p>Halaman {{ $page->number === 0 ? 'Sampul' : $page->number }} · {{ $page->title }}</p>
    </div>
    <div class="actions">
        @if($version->status === 'published')
            <a class="button small" href="{{ route('book.show', [$version, $page->number]) }}">Buka di E-book</a>
        @endif
        <a class="button small" href="{{ route('editor.index') }}">&larr; Daftar buku</a>
    </div>
</header>

<div class="room-grid" data-hotspot-editor>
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
            <div class="actions" style="margin-top:16px;">
                <label class="check">
                    <input type="checkbox" data-hotspot-toggle checked> Tampilkan kotak tombol (<span data-hotspot-count>{{ count($page->links ?? []) }}</span>)
                </label>
                <button type="button" class="button small" data-hotspot-add>+ Tambah kotak</button>
            </div>
        </div>

        <figure class="book-sheet show-hotspots" data-hotspot-stage
                aria-label="Kanvas editor {{ $page->number === 0 ? 'Sampul' : 'Halaman '.$page->number }}"
                style="aspect-ratio: {{ $page->width * $frameW }} / {{ $page->height * $frameH }}">
            <img src="{{ route('book.image', [$version, $page->number]) }}?v={{ $page->updated_at?->timestamp ?? 1 }}"
                 alt="Halaman {{ $page->number }}. {{ $page->title }}"
                 draggable="false"
                 style="width:{{ 100 / $frameW }}%;left:{{ -100 * $left / $frameW }}%;top:{{ -100 * $top / $frameH }}%">
            <div class="hotspot-overlay" data-hotspot-layer></div>
        </figure>
    </div>

    <div class="stack">
        <form class="panel stack compact" method="post" action="{{ route('editor.links', [$version, $page->number]) }}" data-hotspot-form>
            @csrf
            @method('put')
            <div class="split">
                <h2>Editor kotak tombol</h2>
                <span class="badge" data-hotspot-count-badge>{{ count($page->links ?? []) }} kotak</span>
            </div>
            <p class="muted">Seret kotak langsung pada gambar untuk memindahkan posisi, atau tarik sudut/tepi kotak untuk mengubah ukuran.</p>

            <input type="hidden" name="links_json" data-hotspot-input value="{{ json_encode($page->links ?? [], JSON_UNESCAPED_UNICODE) }}">

            <div class="hotspot-inspector stack compact" data-hotspot-inspector hidden>
                <div class="split">
                    <strong data-inspector-title>Kotak #1</strong>
                    <button type="button" class="button small danger" data-hotspot-delete>Hapus kotak</button>
                </div>
                <div class="fields">
                    <label>Halaman tujuan
                        <input type="number" min="0" max="999" data-field="dest">
                    </label>
                    <label>Lebar (W)
                        <input type="number" step="0.001" min="0.01" max="1" data-field="w">
                    </label>
                    <label class="wide">Label tautan
                        <input type="text" maxlength="140" data-field="label">
                    </label>
                    <label>Posisi X
                        <input type="number" step="0.001" min="0" max="0.99" data-field="x">
                    </label>
                    <label>Posisi Y
                        <input type="number" step="0.001" min="0" max="0.99" data-field="y">
                    </label>
                    <label>Tinggi (H)
                        <input type="number" step="0.001" min="0.01" max="1" data-field="h">
                    </label>
                </div>
            </div>

            <div class="hotspot-list" data-hotspot-list></div>

            <div class="actions">
                <button type="submit" class="button primary">Simpan semua kotak tombol</button>
            </div>

            <details class="accordion">
                <summary>Mode JSON lanjutan</summary>
                <p class="muted">Format tiap item: <code>[halaman_tujuan, "Label", x, y, w, h]</code> (skala 0-1).</p>
                <textarea rows="6" spellcheck="false" data-hotspot-raw>{{ json_encode($page->links ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</textarea>
                <button type="button" class="button small" data-hotspot-apply-raw style="margin-top:6px;">Terapkan JSON ke kanvas</button>
            </details>
        </form>

        @if($version->status === 'draft')
            <form class="panel stack compact" action="{{ route('editor.upload', [$version, $page->number]) }}" method="post" enctype="multipart/form-data">
                @csrf
                <h2>Ganti gambar halaman</h2>
                <label>PNG, JPG, atau WebP <input name="image" type="file" accept="image/png,image/jpeg,image/webp" required></label>
                <label class="check"><input type="checkbox" name="same_layout" value="1" checked> Pertahankan kotak tombol saat ini</label>
                <button class="button" type="submit">Unggah gambar baru</button>
            </form>
            <form class="panel stack compact" method="post" action="{{ route('editor.publish', $version) }}"
                  data-confirm="Terbitkan edisi {{ $version->title }}?">
                @csrf
                <h2>Terbitkan edisi</h2>
                <p class="muted">Terbitkan draf agar muncul di E-book dan tersedia untuk penugasan.</p>
                <button class="button primary" type="submit">Terbitkan edisi</button>
            </form>
        @endif

        <details class="panel accordion">
            <summary>+ Tambah halaman baru ke buku ini</summary>
            <form class="stack compact" method="post" action="{{ route('editor.page.add', $version) }}" enctype="multipart/form-data">
                @csrf
                <label>Nomor halaman <input type="number" name="number" min="0" max="999" value="{{ $nextSuggestedNumber }}" required></label>
                <label>Judul halaman <input name="title" placeholder="Halaman {{ $nextSuggestedNumber }}" maxlength="140"></label>
                <label>Gambar halaman <input type="file" name="image" accept="image/png,image/jpeg,image/webp" required></label>
                <button class="button" type="submit">Tambahkan halaman</button>
            </form>
        </details>
    </div>
</div>
@endsection

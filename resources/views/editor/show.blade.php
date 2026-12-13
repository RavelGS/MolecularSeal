@extends('layouts.app')
@section('title', 'Tinjau edisi')

@section('content')
<header class="page-title split">
    <div><p class="eyebrow">{{ $version->status === 'draft' ? 'Draf edisi' : 'Edisi terbit' }}</p><h1>{{ $version->title }}</h1><p>Halaman {{ $page->number }} · {{ $page->title }}</p></div>
    <a class="button" href="{{ route('editor.index') }}">Daftar edisi</a>
</header>
<div class="room-grid">
    <div class="reader stack">
        <label>Halaman <select data-go>@foreach($numbers as $number)<option value="{{ route('editor.show', [$version, $number]) }}" @selected($number === $page->number)>{{ $number }}</option>@endforeach</select></label>
        @include('book.sheet', ['hotspots' => []])
    </div>
    <div class="stack">
        @if($version->status === 'draft')
            <form class="panel stack" action="{{ route('editor.upload', [$version, $page->number]) }}" method="post" enctype="multipart/form-data">
                @csrf<h2>Gambar halaman</h2>
                <label>PNG, JPG, atau WebP <input name="image" type="file" accept="image/png,image/jpeg,image/webp" required></label>
                <label class="check"><input type="checkbox" name="same_layout" value="1"> Tata letak dan nomor tujuan sama</label>
                @if($page->links)
                    <details class="accordion">
                        <summary>Koordinat area klik</summary>
                        <p class="muted">Jika posisi berubah, sesuaikan [x, y, lebar, tinggi] dari kiri atas dalam skala 0–1. Urutan dan tujuan tautan tetap mengikuti edisi.</p>
                        <ol>@foreach($page->links as $link)<li>{{ $link[1] }}</li>@endforeach</ol>
                        <label>Koordinat JSON <textarea name="areas" rows="7" spellcheck="false">{{ old('areas', json_encode(array_map(fn ($link) => array_slice($link, 2), $page->links), JSON_PRETTY_PRINT)) }}</textarea></label>
                    </details>
                @endif
                <button class="button primary" type="submit">Simpan gambar asli</button>
            </form>
            <form class="panel stack" method="post" action="{{ route('editor.publish', $version) }}">
                @csrf<h2>Terbitkan edisi</h2><p class="muted">Setelah terbit, edisi ini terkunci dan bisa dipilih untuk tugas baru.</p>
                <button class="button" type="submit">Terbitkan</button>
            </form>
        @else
            <section class="panel stack"><h2>Edisi terkunci</h2><p>Buat draf untuk mengganti gambar atau area klik.</p><a class="button" href="{{ route('book.show', [$version, $page->number]) }}">Buka e-book</a></section>
        @endif
    </div>
</div>
@endsection

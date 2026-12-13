@extends('layouts.app')
@section('title', 'E-book')

@section('content')
<header class="page-title"><p class="eyebrow">{{ $version->title }}</p><h1>E-book Molecular Seal</h1>
    <p>{{ $version->assignable || isset($version->catalog['reader_entry']) ? 'Klik pilihan atau tautan pada gambar untuk membuka halaman tujuan.' : 'Gambar referensi target Unity tersedia pada halaman 5 dan 11.' }}</p>
</header>
<section class="reader stack">
    <div class="split reader-controls">
        <div class="actions">
            <label>Edisi
                <select data-go>
                    @foreach($versions as $item)
                        <option value="{{ route('book.show', [$item, $item->catalog['reader_entry'] ?? 5]) }}" @selected($item->id === $version->id)>{{ $item->title }}</option>
                    @endforeach
                </select>
            </label>
            <label>Halaman
                <select data-go>
                    @if(!$numbers->contains($number))<option value="" selected>{{ $number }} · belum tersedia</option>@endif
                    @foreach($numbers as $item)<option value="{{ route('book.show', [$version, $item]) }}" @selected($item === $number)>{{ $item === 0 ? 'Sampul' : $item }}</option>@endforeach
                </select>
            </label>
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
@endsection

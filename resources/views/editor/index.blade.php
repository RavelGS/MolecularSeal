@extends('layouts.app')
@section('title', 'Kelola buku')

@section('content')
<header class="page-title"><p class="eyebrow">Tim konten</p><h1>Edisi buku</h1><p>Setiap tugas tetap terikat pada edisi yang dipilih guru.</p></header>
<div class="room-grid">
    <section class="panel stack">
        <h2>Daftar edisi</h2>
        @foreach($versions as $version)
            <div class="row">
                <div><strong>{{ $version->title }}</strong><p class="muted">{{ $version->pages_count }} halaman · {{ $version->status === 'published' ? 'Terbit' : 'Draf' }}</p></div>
                <a class="button small" href="{{ route('editor.show', [$version, 5]) }}">{{ $version->status === 'draft' ? 'Tinjau draf' : 'Lihat' }}</a>
            </div>
        @endforeach
    </section>
    @if($source)
        <form class="panel stack" method="post" action="{{ route('editor.draft', $source) }}">
            @csrf<h2>Buat draf edisi</h2>
            <p class="muted">Salin edisi {{ $source->title }} sebelum mengganti gambar halaman.</p>
            <label>Judul edisi <input name="title" required maxlength="120"></label>
            <label>ID versi <input name="slug" required maxlength="100" placeholder="molecular-seal-v2"></label>
            <button class="button primary" type="submit">Buat draf</button>
        </form>
    @endif
</div>
@endsection

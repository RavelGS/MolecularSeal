@extends('layouts.app')
@section('title', 'Kelola buku')

@section('content')
<header class="page-title split">
    <div>
        <p class="eyebrow">Tim konten</p>
        <h1>Edisi buku</h1>
        <p>Setiap tugas kelas tetap terikat pada edisi yang dipilih guru saat penugasan dibuat.</p>
    </div>
    @if($source)
        <button type="button" class="button primary" data-open-dialog="new-draft-modal">+ Buat draf edisi</button>
    @endif
</header>

<section class="panel stack compact">
    <div class="split">
        <h2>Daftar edisi</h2>
        <span class="muted">{{ $versions->count() }} edisi</span>
    </div>
    <div class="rows">
        @foreach($versions as $version)
            <div class="row">
                <div class="stack compact" style="gap:3px;">
                    <div class="actions" style="gap:7px;">
                        <strong>{{ $version->title }}</strong>
                        <span class="badge {{ $version->status === 'published' ? 'done' : 'working' }}">
                            {{ $version->status === 'published' ? 'Terbit' : 'Draf' }}
                        </span>
                    </div>
                    <p class="muted">{{ $version->pages_count }} halaman · <code>{{ $version->slug }}</code></p>
                </div>
                <a class="button small" href="{{ route('editor.show', [$version, 5]) }}">{{ $version->status === 'draft' ? 'Tinjau draf' : 'Lihat' }}</a>
            </div>
        @endforeach
    </div>
</section>

@if($source)
    <dialog id="new-draft-modal" class="modal-dialog compact-modal">
        <div class="split modal-head">
            <div>
                <p class="eyebrow">Salin dari {{ $source->title }}</p>
                <h2>Buat draf edisi</h2>
            </div>
            <form method="dialog"><button class="button small">Tutup</button></form>
        </div>
        <form class="stack compact" method="post" action="{{ route('editor.draft', $source) }}">
            @csrf
            <p class="muted">Menyalin seluruh halaman &amp; tautan dari edisi aktif agar aman diubah sebelum diterbitkan.</p>
            <label>Judul edisi <input name="title" placeholder="Molecular Seal v2" required maxlength="120"></label>
            <label>ID versi <input name="slug" required maxlength="100" placeholder="molecular-seal-v2" style="font-family:var(--mono);"></label>
            <div class="actions"><button class="button primary" type="submit">Buat draf</button></div>
        </form>
    </dialog>
@endif
@endsection

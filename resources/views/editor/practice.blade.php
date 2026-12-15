@extends('layouts.app')
@section('title', 'Latihan publik')

@section('content')
<header class="page-title split">
    <div>
        <p class="eyebrow">Tim konten</p>
        <h1>Latihan publik</h1>
        <p>Kelola katalog kasus latihan dan publikasi revisi untuk akses publik.</p>
    </div>
    <button type="button" class="button primary" data-open-dialog="create-practice-modal">+ Buat draf kasus</button>
</header>

<section class="panel stack compact">
    <div class="split">
        <h2>Daftar kasus katalog</h2>
        <span class="muted">{{ $cases->count() }} kasus</span>
    </div>
    <div class="rows">
        @forelse($cases as $item)
            @isset($item->edition->catalog['drafts'][$item->case_key])
                <div class="row">
                    <div class="stack compact" style="gap:3px;">
                        <div class="actions" style="gap:7px;">
                            <strong><code>{{ $item->case_key }}</code></strong>
                            <span class="badge {{ $item->current ? 'done' : 'working' }}">
                                {{ $item->current ? 'Terbit r'.$item->current->revision : 'Privat' }}
                            </span>
                        </div>
                        <small class="muted">Edisi: {{ $item->edition->slug }}</small>
                    </div>
                    <a class="button small" href="{{ route('practice.show', $item) }}">Edit draf</a>
                </div>
            @endisset
        @empty
            <p class="muted">Belum ada kasus latihan publik. Klik <strong>+ Buat draf kasus</strong> untuk menambahkan draf pertama.</p>
        @endforelse
    </div>
</section>

<dialog id="create-practice-modal" class="modal-dialog" @if($errors->any()) open @endif>
    <div class="split modal-head">
        <div>
            <p class="eyebrow">Katalog publik</p>
            <h2>Buat draf kasus</h2>
        </div>
        <form method="dialog"><button class="button small">Tutup</button></form>
    </div>
    <form method="post" class="stack compact" action="{{ route('practice.store') }}">
        @csrf
        <div class="fields">
            <label>ID kasus permanen
                <input required name="case_key" placeholder="ms60-k1" value="{{ old('case_key') }}" pattern="[a-z][a-z0-9-]{0,79}" style="font-family:var(--mono);">
            </label>
            <label>ID edisi latihan
                <input required name="edition" list="editions" placeholder="practice-ms60" value="{{ old('edition') }}" style="font-family:var(--mono);">
            </label>
        </div>
        <datalist id="editions">@foreach($editions as $edition)<option value="{{ $edition->slug }}">@endforeach</datalist>
        <div class="split">
            <span class="field-label" style="font-size:.82rem; font-weight:600;">Isi kasus (JSON)</span>
            <div class="actions" style="gap:8px;">
                <span id="new-draft-status" class="json-status"></span>
                <button type="button" class="button small" data-json-format="new-draft-json" data-json-status="new-draft-status">Format &amp; Validasi JSON</button>
            </div>
        </div>
        <textarea id="new-draft-json" required rows="10" name="draft" spellcheck="false" placeholder='{"title": "...", "pages": [], "quizzes": []}' aria-label="Isi kasus JSON">{{ old('draft') }}</textarea>
        <div class="actions">
            <button class="button primary" type="submit">Simpan draf</button>
        </div>
    </form>
</dialog>
@endsection

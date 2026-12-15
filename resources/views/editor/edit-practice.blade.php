@extends('layouts.app')
@section('title', 'Edit latihan')

@section('content')
<header class="page-title split">
    <div>
        <p class="eyebrow">Latihan publik · {{ $case->edition->slug }}</p>
        <h1>{{ $case->case_key }}</h1>
        <p>
            Status:
            <span class="badge {{ $case->current ? 'done' : 'working' }}">
                {{ $case->current ? 'Terbit r'.$case->current->revision : 'Privat' }}
            </span>
        </p>
    </div>
    <a class="button small" href="{{ route('practice.index') }}">&larr; Semua latihan</a>
</header>

<form method="post" class="panel stack compact" action="{{ route('practice.update', $case) }}">
    @csrf @method('PUT')
    <div class="split">
        <label for="edit-draft-json" style="color:var(--ink);">Isi draf (JSON)</label>
        <div class="actions" style="gap:8px;">
            <span id="edit-draft-status" class="json-status"></span>
            <button type="button" class="button small" data-json-format="edit-draft-json" data-json-status="edit-draft-status">Format &amp; Validasi JSON</button>
        </div>
    </div>
    <textarea id="edit-draft-json" required rows="18" name="draft" spellcheck="false">{{ old('draft', json_encode($draft, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}</textarea>
    <div class="split">
        <small class="muted">Gunakan ID tetap. Gambar mengikuti nomor halaman edisi latihan. Simpan sebelum menerbitkan.</small>
        <button class="button primary" type="submit">Simpan draf</button>
    </div>
</form>

@if($source = $case->edition->catalog['source'] ?? null)
    <details class="panel accordion">
        <summary>Sumber draf ({{ $source['filename'] }} · {{ $source['version'] }})</summary>
        <ul style="font-size:.86rem; color:var(--muted); margin:8px 0 0; padding-left:18px; display:grid; gap:4px;">
            @foreach($source['quizzes'] as $quiz)
                <li>Slide {{ $quiz['slide'] }}, halaman {{ $quiz['page'] }} · {{ $quiz['code'] ?? 'Keputusan redaksi tanpa kode cetak' }} · kunci halaman {{ $quiz['key_page'] }}</li>
            @endforeach
        </ul>
    </details>
@endif

<section class="panel stack compact">
    <h2>Publikasi &amp; status</h2>
    <form method="post" class="stack compact" action="{{ route('practice.publish', $case) }}"
          data-confirm="Terbitkan revisi publik untuk kasus {{ $case->case_key }}?">
        @csrf
        <label class="check">
            <input type="checkbox" name="public_practice" required>
            <span>Saya menyetujui akses publik ke draf tersimpan, gambar, dan kunci latihan (bukan materi tugas privat).</span>
        </label>
        <div class="actions">
            <button class="button primary" type="submit">Terbitkan revisi</button>
        </div>
    </form>
    <div class="actions" style="border-top:1px solid var(--line); padding-top:10px;">
        @if($case->current)
            <form method="post" action="{{ route('practice.withdraw', $case) }}"
                  data-confirm="Tarik publikasi revisi r{{ $case->current->revision }} dari katalog publik?">
                @csrf
                <button class="button danger small" type="submit">Tarik publikasi r{{ $case->current->revision }}</button>
            </form>
        @else
            <form method="post" action="{{ route('practice.destroy', $case) }}"
                  data-confirm="Hapus permanen draf kasus {{ $case->case_key }}?">
                @csrf @method('DELETE')
                <button class="button danger small" type="submit">Hapus draf</button>
            </form>
        @endif
    </div>
</section>
@endsection

@extends('layouts.app')
@section('title', 'Kelola buku')

@section('content')
<header class="page-title split">
    <div>
        <p class="eyebrow">Tim konten</p>
        <h1>Edisi &amp; katalog buku</h1>
        <p>Tambahkan buku baru, perbaiki kotak tombol halaman secara visual, atau sembunyikan buku lama yang sudah tidak relevan.</p>
    </div>
    <div class="actions">
        @if($source)
            <button type="button" class="button" data-open-dialog="new-draft-modal">+ Salin draf MS60</button>
        @endif
        <button type="button" class="button primary" data-open-dialog="new-book-modal">+ Tambah buku baru</button>
    </div>
</header>

<section class="panel stack compact">
    <div class="split">
        <h2>Daftar buku</h2>
        <span class="muted">{{ $versions->count() }} buku</span>
    </div>
    <div class="rows">
        @foreach($versions as $version)
            @php
                $badgeClass = match ($version->status) {
                    'published' => 'done',
                    'hidden' => 'status-hidden',
                    default => 'working',
                };
                $badgeText = match ($version->status) {
                    'published' => 'Terbit',
                    'hidden' => 'Disembunyikan',
                    default => 'Draf',
                };
                $entryPage = $version->pages_min_number ?? 1;
            @endphp
            <div class="row">
                <div class="stack compact" style="gap:3px;">
                    <div class="actions" style="gap:7px;">
                        <strong>{{ $version->title }}</strong>
                        <span class="badge {{ $badgeClass }}">{{ $badgeText }}</span>
                        @if($version->assignments_count > 0)
                            <span class="badge">{{ $version->assignments_count }} tugas kelas</span>
                        @endif
                    </div>
                    <p class="muted">{{ $version->pages_count }} halaman · <code>{{ $version->slug }}</code></p>
                </div>
                <div class="actions">
                    @if($version->pages_count > 0)
                        <a class="button small" href="{{ route('editor.show', [$version, $entryPage]) }}">Edit halaman &amp; tombol</a>
                    @else
                        <button type="button" class="button small" data-open-dialog="add-page-modal-{{ $version->id }}">+ Unggah halaman 1</button>
                    @endif

                    @if($version->status !== 'draft')
                        <form method="post" action="{{ route('editor.visibility', $version) }}">
                            @csrf
                            <button type="submit" class="button small">
                                {{ $version->status === 'hidden' ? 'Tampilkan lagi' : 'Sembunyikan' }}
                            </button>
                        </form>
                    @endif

                    @if($version->assignments_count === 0)
                        <form method="post" action="{{ route('editor.destroy', $version) }}"
                              data-confirm="Hapus buku '{{ $version->title }}' beserta seluruh halaman gambarnya? Tindakan ini permanen.">
                            @csrf
                            @method('delete')
                            <button type="submit" class="button small danger">Hapus</button>
                        </form>
                    @else
                        <button type="button" class="button small" disabled title="Buku dipakai tugas kelas. Gunakan Sembunyikan.">Dipakai kelas</button>
                    @endif
                </div>
            </div>

            @if($version->pages_count === 0)
                <dialog id="add-page-modal-{{ $version->id }}" class="modal-dialog compact-modal">
                    <div class="split modal-head">
                        <div>
                            <p class="eyebrow">{{ $version->title }}</p>
                            <h2>Unggah halaman pertama</h2>
                        </div>
                        <form method="dialog"><button class="button small">Tutup</button></form>
                    </div>
                    <form class="stack compact" method="post" action="{{ route('editor.page.add', $version) }}" enctype="multipart/form-data">
                        @csrf
                        <label>Nomor halaman <input type="number" name="number" min="0" max="999" value="1" required></label>
                        <label>Judul halaman <input name="title" placeholder="Halaman 1" maxlength="140"></label>
                        <label>Gambar halaman (PNG/JPG/WebP) <input type="file" name="image" accept="image/png,image/jpeg,image/webp" required></label>
                        <div class="actions"><button class="button primary" type="submit">Simpan halaman</button></div>
                    </form>
                </dialog>
            @endif
        @endforeach
    </div>
</section>

<dialog id="new-book-modal" class="modal-dialog">
    <div class="split modal-head">
        <div>
            <p class="eyebrow">Katalog web</p>
            <h2>Tambahkan buku baru</h2>
        </div>
        <form method="dialog"><button class="button small">Tutup</button></form>
    </div>
    <form class="stack compact" method="post" action="{{ route('editor.store') }}" enctype="multipart/form-data">
        @csrf
        <p class="muted">Unggah halaman gambar (urut dari halaman 1). Anda bisa menambahkan kotak tombol interaktif pada setiap halaman setelah buku dibuat.</p>
        <div class="fields">
            <label class="wide">Judul buku <input name="title" placeholder="Contoh: Modul Hemostasis Lanjutan" required maxlength="140"></label>
            <label>Slug / ID URL (opsional) <input name="slug" maxlength="64" placeholder="otomatis-dari-judul" style="font-family:var(--mono);"></label>
            <label>File halaman (boleh lebih dari 1) <input type="file" name="pages[]" multiple accept="image/png,image/jpeg,image/webp"></label>
        </div>
        <label class="check"><input type="checkbox" name="publish_now" value="1" checked> Langsung terbitkan di halaman E-book (jika ada halaman yang diunggah)</label>
        <div class="actions"><button class="button primary" type="submit">Simpan buku</button></div>
    </form>
</dialog>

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

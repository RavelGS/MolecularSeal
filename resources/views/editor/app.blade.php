@extends('layouts.app')
@section('title', 'Kelola Aplikasi & QR')

@section('content')
<header class="page-title split">
    <div>
        <p class="eyebrow">Tim konten · Distribusi APK</p>
        <h1>Aplikasi Android &amp; QR Permanen</h1>
        <p>Unggah atau ganti file APK di sini. QR Code dan tautan unduh tetap sama, lalu otomatis mengarah ke versi yang sedang aktif.</p>
    </div>
    <div class="actions">
        <a class="button small" href="{{ route('app.show') }}" target="_blank" rel="noopener">Lihat halaman publik &nearr;</a>
        <button type="button" class="button primary" data-open-dialog="release-upload-modal">+ Rilis versi baru</button>
    </div>
</header>

<div class="two-columns">
    <section class="panel stack compact">
        <div class="split">
            <div>
                <p class="eyebrow">Status Aktif</p>
                <h2>{{ $active ? 'Versi '.$active['version'] : 'Belum ada rilis aktif' }}</h2>
            </div>
            @if($active)
                <span class="badge done">Aktif di /app</span>
            @else
                <span class="badge working">Kosong</span>
            @endif
        </div>
        @if($active)
            <p class="muted">
                Sumber: <strong>{{ $active['source'] === 'upload' ? 'Berkas APK di VPS' : 'Tautan Eksternal' }}</strong>
                · Ukuran: <strong>{{ $active['size_label'] ?? '-' }}</strong>
                · Diunduh: <strong>{{ number_format((int) ($active['downloads'] ?? 0)) }}×</strong>
            </p>
            @if(!empty($active['notes']))
                <p style="font-size:.88rem; color:var(--ink);">{{ $active['notes'] }}</p>
            @endif
        @else
            <p class="muted">Klik <strong>+ Rilis versi baru</strong> untuk mengunggah berkas <code>.apk</code> atau menautkan rilis GitHub/Drive.</p>
        @endif

        <div class="stack compact" style="border-top:1px solid var(--line); padding-top:10px;">
            <span class="field-label" style="font-size:.76rem; text-transform:uppercase; letter-spacing:.06em;">Tautan Permanen (Tidak Berubah Saat Update)</span>
            <div class="split" style="gap:6px;">
                <input id="editor-landing-url" value="{{ $landingUrl }}" readonly style="flex:1; font-family:var(--mono); font-size:.8rem;">
                <button type="button" class="button small" data-copy-target="editor-landing-url">Salin /app</button>
            </div>
            <div class="split" style="gap:6px;">
                <input id="editor-direct-url" value="{{ $directUrl }}" readonly style="flex:1; font-family:var(--mono); font-size:.8rem;">
                <button type="button" class="button small" data-copy-target="editor-direct-url">Salin /download</button>
            </div>
            <small class="muted">Batas upload PHP saat ini: <code>upload_max_filesize={{ $maxUploadLabel }}</code>, <code>post_max_size={{ $maxPostLabel }}</code>. Untuk APK besar di VPS, sesuaikan Nginx <code>client_max_body_size</code> &amp; <code>php.ini</code> atau gunakan mode Tautan Eksternal.</small>
        </div>
    </section>

    <section class="panel stack compact">
        <div class="split">
            <div>
                <p class="eyebrow">Cetak Buku / Poster</p>
                <h2>Generator QR Permanen</h2>
            </div>
            <span class="badge">SVG &amp; PNG</span>
        </div>
        <div class="split" style="align-items:center; gap:16px;">
            <div class="qr-frame" id="editor-qr-box" data-qr-box data-qr-url="{{ $landingUrl }}" data-qr-size="168"></div>
            <div class="stack compact" style="flex:1; min-width:200px;">
                <label>URL tujuan QR (bisa ganti ke domain VPS untuk cetak)
                    <input type="url" id="qr-custom-url" value="{{ $landingUrl }}" data-qr-input="editor-qr-box" style="font-family:var(--mono); font-size:.8rem;">
                </label>
                <div class="actions">
                    <button type="button" class="button small" data-qr-preset="{{ $landingUrl }}" data-qr-target="qr-custom-url">Halaman /app</button>
                    <button type="button" class="button small" data-qr-preset="{{ $directUrl }}" data-qr-target="qr-custom-url">Langsung /download</button>
                    <button type="button" class="button small" data-qr-preset="https://kelompok40.pwi2.my.id/app" data-qr-target="qr-custom-url">VPS Produksi</button>
                </div>
                <div class="actions">
                    <button type="button" class="button primary small" data-qr-download="svg" data-qr-source="#editor-qr-box" data-qr-filename="QR-MolecularSeal-App.svg">Unduh SVG</button>
                    <button type="button" class="button small" data-qr-download="png" data-qr-source="#editor-qr-box" data-qr-filename="QR-MolecularSeal-App.png">Unduh PNG</button>
                </div>
            </div>
        </div>
    </section>
</div>

<section class="panel stack compact">
    <div class="split">
        <h2>Riwayat Rilis Aplikasi</h2>
        <span class="muted">{{ count($releases) }} versi tersimpan</span>
    </div>
    <div class="rows">
        @forelse($releases as $rel)
            @php $isActive = $rel['id'] === $activeId; @endphp
            <div class="row">
                <div class="stack compact" style="gap:3px;">
                    <div class="actions" style="gap:7px;">
                        <strong>{{ $rel['version'] }}</strong>
                        @if($isActive)
                            <span class="badge done">Aktif</span>
                        @else
                            <span class="badge">Arsip</span>
                        @endif
                        <span class="badge">{{ $rel['source'] === 'upload' ? 'VPS APK' : 'Link Eksternal' }}</span>
                    </div>
                    <small class="muted">
                        {{ $rel['size_label'] ?? '-' }}
                        · {{ number_format((int) ($rel['downloads'] ?? 0)) }}× unduh
                        · {{ \Carbon\Carbon::parse($rel['published_at'])->format('d/m/Y H:i') }}
                        · oleh {{ $rel['uploaded_by'] ?? 'Editor' }}
                    </small>
                    @if(!empty($rel['notes']))
                        <small>{{ $rel['notes'] }}</small>
                    @endif
                </div>
                <div class="actions">
                    @unless($isActive)
                        <form method="post" action="{{ route('editor.app.activate', $rel['id']) }}">
                            @csrf
                            <button type="submit" class="button small">Aktifkan</button>
                        </form>
                    @endunless
                    <form method="post" action="{{ route('editor.app.destroy', $rel['id']) }}"
                          data-confirm="Hapus rilis {{ $rel['version'] }} beserta berkas APK-nya?">
                        @csrf @method('DELETE')
                        <button type="submit" class="button danger small">Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="muted">Belum ada versi aplikasi yang diunggah. Klik <strong>+ Rilis versi baru</strong> di kanan atas untuk memulai.</p>
        @endforelse
    </div>
</section>

<dialog id="release-upload-modal" class="modal-dialog" @if($errors->any()) open @endif>
    <div class="split modal-head">
        <div>
            <p class="eyebrow">Rilis baru</p>
            <h2>Unggah / Tautkan Versi APK</h2>
        </div>
        <form method="dialog"><button class="button small">Tutup</button></form>
    </div>
    <form method="post" action="{{ route('editor.app.store') }}" enctype="multipart/form-data" class="stack compact">
        @csrf
        <div class="fields">
            <label>Nomor versi
                <input name="version" required maxlength="40" placeholder="v1.0.0" value="{{ old('version') }}" style="font-family:var(--mono);">
            </label>
            <label>Sumber berkas
                <select name="source" data-release-source>
                    <option value="upload" @selected(old('source', 'upload') === 'upload')>Unggah berkas .apk ke VPS</option>
                    <option value="external" @selected(old('source') === 'external')>Tautan eksternal (GitHub / Drive)</option>
                </select>
            </label>
        </div>

        <div data-source-panel="upload" @if(old('source') === 'external') hidden @endif>
            <label>Berkas Android (.apk)
                <input type="file" name="apk_file" accept=".apk,application/vnd.android.package-archive">
            </label>
        </div>

        <div class="fields" data-source-panel="external" @if(old('source', 'upload') !== 'external') hidden @endif>
            <label class="wide">Tautan unduhan langsung (HTTPS)
                <input type="url" name="external_url" placeholder="https://github.com/.../releases/download/v1.0.0/MolecularSeal.apk" value="{{ old('external_url') }}">
            </label>
            <label class="wide">Perkiraan ukuran berkas (opsional)
                <input name="size_label" maxlength="40" placeholder="Misal: 84 MB" value="{{ old('size_label') }}">
            </label>
        </div>

        <label>Catatan pembaruan (opsional)
            <textarea name="notes" rows="3" maxlength="1000" placeholder="Perbaikan tracking marker AN07, sinkronisasi kelas offline...">{{ old('notes') }}</textarea>
        </label>

        <label class="check">
            <input type="checkbox" name="activate" value="1" checked>
            <span>Langsung aktifkan sebagai versi terbaru pada QR &amp; tombol unduh</span>
        </label>

        <div class="actions">
            <button type="submit" class="button primary">Simpan rilis</button>
        </div>
    </form>
</dialog>
@endsection

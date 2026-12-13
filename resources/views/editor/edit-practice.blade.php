@extends('layouts.app')
@section('title', 'Edit latihan')
@section('content')
<a href="{{ route('practice.index') }}">Semua latihan</a>
<h1>{{ $case->case_key }} · {{ $case->edition->slug }}</h1>
<form method="post" class="panel stack" action="{{ route('practice.update', $case) }}">
    @csrf @method('PUT')
    <label>Isi draf (JSON) <textarea required rows="26" name="draft" style="width:100%;font-family:monospace">{{ old('draft', json_encode($draft, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}</textarea></label>
    <p>Gunakan ID tetap. Gambar mengikuti nomor halaman edisi latihan. Simpan sebelum menerbitkan.</p>
    <button class="button primary">Simpan draf</button>
</form>
@if($source = $case->edition->catalog['source'] ?? null)
<section class="panel stack">
    <h2>Sumber draf</h2>
    <p>{{ $source['filename'] }} · {{ $source['version'] }}</p>
    <ul>
        @foreach($source['quizzes'] as $quiz)
            <li>Slide {{ $quiz['slide'] }}, halaman {{ $quiz['page'] }} · {{ $quiz['code'] ?? 'Keputusan redaksi tanpa kode cetak' }} · kunci halaman {{ $quiz['key_page'] }}</li>
        @endforeach
    </ul>
</section>
@endif
<section class="panel stack">
<form method="post" action="{{ route('practice.publish', $case) }}">
    @csrf
    <label><input type="checkbox" name="public_practice" required> Saya menyetujui akses publik ke draf tersimpan, gambar dan kunci latihan. Tidak ada materi tugas privat.</label>
    <button class="button primary">Terbitkan</button>
</form>
@if($case->current)
    <form method="post" action="{{ route('practice.withdraw', $case) }}">@csrf<button class="button">Tarik publikasi r{{ $case->current->revision }}</button></form>
@else
    <form method="post" action="{{ route('practice.destroy', $case) }}">@csrf @method('DELETE')<button class="button">Hapus draf</button></form>
@endif
</section>
@endsection

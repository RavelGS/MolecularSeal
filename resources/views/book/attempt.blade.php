@extends('layouts.app')
@section('title', 'Pengerjaan tugas')

@section('content')
<header class="page-title split">
    <div><p class="eyebrow">Kasus {{ substr($assignment->case_id, 1) }} · Percobaan {{ $attempt->ordinal }}</p><h1>{{ $assignment->name }}</h1><p>Halaman {{ $number }} · {{ $version->title }}</p></div>
    <a class="button" href="{{ $attempt->submitted_at ? route('attempt.result', $attempt) : route('portal') }}">Kembali</a>
</header>
<div class="reader stack">
    @unless($attempt->submitted_at)
        <section class="panel stack compact">
            <div class="split">
                <div><strong>{{ $progress }} dari {{ $required->count() }} soal wajib</strong><p class="muted">Jawaban pertama tersimpan saat pilihan diklik.</p></div>
                <div class="actions">
                    <a class="button small" href="{{ route('attempt.read', [$attempt, 32]) }}">Jejak buku</a>
                    <a class="button small" href="{{ route('attempt.read', [$attempt, $nextRequired]) }}">{{ $nextRequired === 40 ? 'Ke gerbang hasil' : 'Ke soal wajib berikutnya' }}</a>
                </div>
            </div>
            <progress max="{{ $required->count() }}" value="{{ $progress }}" aria-label="Soal wajib selesai"></progress>
            @if($quiz && $answers->has($quiz['quiz_id']))<p class="muted">Pilihan pertama {{ $quiz['quiz_id'] }}: <strong>{{ $answers[$quiz['quiz_id']] }}</strong></p>@endif
        </section>
    @endunless
    @if($showSubmit)
        <form class="panel stack" method="post" action="{{ route('attempt.submit', $attempt) }}">
            @csrf
            <h2>Kirim hasil ke guru</h2>
            @if($progress === $required->count())
                <div class="actions"><button class="button primary" type="submit">Kirim hasil</button></div>
            @else
                <p>Masih ada {{ $required->count() - $progress }} soal wajib yang belum dijawab.</p>
            @endif
        </form>
    @endif
    @include('book.sheet', ['hotspots' => $links])
    @if(!$attempt->submitted_at && $number !== 40 && $links === [])
        <a class="button" href="{{ route('attempt.read', [$attempt, $nextRequired]) }}">Lanjutkan dari jejak</a>
    @endif
</div>
@endsection

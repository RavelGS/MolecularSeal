@extends('layouts.app')
@section('title', 'Pengerjaan tugas')

@section('content')
<header class="page-title split">
    <div>
        <p class="eyebrow">Kasus {{ substr($assignment->case_id, 1) }} · Percobaan {{ $attempt->ordinal }}</p>
        <h1>{{ $assignment->name }}</h1>
        <p>Halaman {{ $number }} · {{ $version->title }}</p>
    </div>
    <a class="button small" href="{{ $attempt->submitted_at ? route('attempt.result', $attempt) : route('portal') }}">&larr; Kembali</a>
</header>

<div class="reader stack">
    @unless($attempt->submitted_at)
        <section class="panel stack compact">
            <div class="split">
                <div>
                    <strong>{{ $progress }} dari {{ $required->count() }} soal wajib</strong>
                    <p class="muted">Pilihan pertama tiap soal langsung tersimpan saat diklik.</p>
                </div>
                <div class="actions">
                    <a class="button small" href="{{ route('attempt.read', [$attempt, 32]) }}">Jejak buku</a>
                    <a class="button primary small" href="{{ route('attempt.read', [$attempt, $nextRequired]) }}">{{ $nextRequired === 40 ? 'Ke gerbang hasil' : 'Soal wajib berikutnya' }}</a>
                </div>
            </div>
            <div class="attempt-progress" role="progressbar" aria-label="Soal wajib selesai" aria-valuemin="0" aria-valuemax="{{ $required->count() }}" aria-valuenow="{{ $progress }}">
                <div class="progress-segments">
                    @for($seg = 1; $seg <= max(1, $required->count()); $seg++)
                        <span class="progress-seg @if($seg <= $progress) is-filled @endif"></span>
                    @endfor
                </div>
            </div>
            @if($quiz && $answers->has($quiz['quiz_id']))
                <p class="muted">Pilihan pertama <code>{{ $quiz['quiz_id'] }}</code>: <strong>{{ $answers[$quiz['quiz_id']] }}</strong></p>
            @endif
        </section>
    @endunless

    @if($showSubmit)
        <form class="panel stack compact" method="post" action="{{ route('attempt.submit', $attempt) }}">
            @csrf
            <div class="split">
                <div>
                    <h2>Kirim hasil ke guru</h2>
                    @if($progress < $required->count())
                        <p class="muted">Masih ada {{ $required->count() - $progress }} soal wajib yang belum dijawab.</p>
                    @else
                        <p class="muted">Seluruh soal wajib sudah lengkap. Kirim untuk melihat nilai resmi.</p>
                    @endif
                </div>
                @if($progress === $required->count())
                    <button class="button primary" type="submit">Kirim hasil</button>
                @endif
            </div>
        </form>
    @endif

    @include('book.sheet', ['hotspots' => $links])

    @if(!$attempt->submitted_at && $number !== 40 && $links === [])
        <div class="actions"><a class="button" href="{{ route('attempt.read', [$attempt, $nextRequired]) }}">Lanjutkan dari jejak &rarr;</a></div>
    @endif
</div>
@endsection

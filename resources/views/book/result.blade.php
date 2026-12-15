@extends('layouts.app')
@section('title', 'Hasil pengerjaan')

@section('content')
@php
    $endingLabels = ['good' => 'Baik', 'neutral' => 'Netral', 'bad' => 'Buruk'];
    $timing = $attempt->timeline();
    $durSec = $timing['duration_seconds'];
    $durText = $durSec === null ? '-' : (intdiv($durSec, 60) > 0 ? intdiv($durSec, 60).' menit '.($durSec % 60).' detik' : $durSec.' detik');
    $endingClass = match ($attempt->ending) {
        'good' => 'ending-good',
        'bad' => 'ending-bad',
        default => 'ending-neutral',
    };
    $endingBadge = match ($attempt->ending) {
        'good' => 'done',
        'bad' => 'wrong',
        default => 'working',
    };
@endphp

<header class="page-title split">
    <div>
        <p class="eyebrow">Percobaan {{ $attempt->ordinal }}</p>
        <h1>Hasil pengerjaan</h1>
        <p>{{ $assignment->name }}</p>
    </div>
    <a class="button small" href="{{ route('portal') }}">&larr; Kembali ke kelas</a>
</header>

<section class="panel score-panel {{ $endingClass }} stack compact">
    <div class="split">
        <div>
            <p class="eyebrow">Nilai akhir</p>
            <p class="score">{{ $attempt->score }}<small> / 100</small></p>
        </div>
        <div class="stack compact" style="justify-items:end;">
            <span class="badge {{ $endingBadge }}">Ending {{ $endingLabels[$attempt->ending] }}</span>
            <small class="muted">Tersimpan {{ $attempt->submitted_at->format('d/m/Y H:i') }}</small>
        </div>
    </div>
    <p class="muted">
        Mulai {{ \Carbon\Carbon::parse($timing['started_at'])->format('d/m/Y H:i:s') }}
        · Selesai {{ \Carbon\Carbon::parse($timing['finished_at'])->format('d/m/Y H:i:s') }}
        · Durasi <strong>{{ $durText }}</strong>
    </p>
    <div class="actions">
        <a class="button primary" href="{{ route('attempt.read', [$attempt, $attempt->ending_page]) }}">Buka halaman ending</a>
        @if($assignment->show_discussion)
            <a class="button" href="{{ route('attempt.read', [$attempt, 46]) }}">Buka pembahasan cetak</a>
        @endif
    </div>
</section>

<section class="panel stack compact">
    <div class="split">
        <h2>Jawaban saya</h2>
        <span class="muted">{{ count($questions) }} soal wajib</span>
    </div>
    @foreach($questions as $quiz)
        @php
            $ans = $answers->get($quiz['quiz_id']);
            $chosen = $ans?->choice;
            $isCorrect = $chosen !== null && $chosen === ($quiz['correct_answer'] ?? null);
        @endphp
        <details class="accordion">
            <summary class="answer-summary">
                <span><code>{{ $quiz['quiz_id'] }}</code> · {{ $quiz['title'] }}</span>
                <span class="actions" style="gap:6px;">
                    <span class="badge">Pilihan {{ $chosen ?? '-' }}</span>
                    @if($assignment->show_discussion)
                        <span class="badge {{ $isCorrect ? 'done' : 'wrong' }}">{{ $isCorrect ? '✓ Benar' : '✕ Salah' }}</span>
                    @endif
                </span>
            </summary>
            <div class="answer-body">
                <p>
                    Pilihan pertama: <strong>{{ $chosen ?? '-' }}</strong>
                    @if($assignment->show_discussion)
                        · Jawaban benar: <strong>{{ $quiz['correct_answer'] }}</strong>
                    @endif
                </p>
                @if($assignment->show_discussion)
                    <p class="muted">{{ $quiz['explanation'] }}</p>
                @endif
            </div>
        </details>
    @endforeach
</section>
@endsection

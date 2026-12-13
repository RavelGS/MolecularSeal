@extends('layouts.app')
@section('title', 'Hasil pengerjaan')

@section('content')
@php($endingLabels = ['good' => 'Baik', 'neutral' => 'Netral', 'bad' => 'Buruk'])
<header class="page-title split">
    <div><p class="eyebrow">Percobaan {{ $attempt->ordinal }}</p><h1>Hasil pengerjaan</h1><p>{{ $assignment->name }}</p></div>
    <a class="button" href="{{ route('portal') }}">Kembali ke kelas</a>
</header>
<section class="panel score-panel stack">
    <div><p class="eyebrow">Nilai akhir</p><p class="score">{{ $attempt->score }}<small> / 100</small></p></div>
    <div><h2>Ending {{ $endingLabels[$attempt->ending] }}</h2><p class="muted">Tersimpan pada {{ $attempt->submitted_at->format('d/m/Y H:i') }}.</p></div>
    @php($timing = $attempt->timeline())
    <p class="muted">Mulai {{ \Carbon\Carbon::parse($timing['started_at'])->format('d/m/Y H:i:s') }} · Selesai {{ \Carbon\Carbon::parse($timing['finished_at'])->format('d/m/Y H:i:s') }} · {{ $timing['duration_seconds'] }} detik</p>
    <div class="actions"><a class="button primary" href="{{ route('attempt.read', [$attempt, $attempt->ending_page]) }}">Buka halaman ending</a></div>
</section>
<section class="panel stack">
    <div class="split">
        <h2>Jawaban saya</h2>
        @if($assignment->show_discussion)
            <a class="button small" href="{{ route('attempt.read', [$attempt, 46]) }}">Buka pembahasan cetak</a>
        @endif
    </div>
    @foreach($questions as $quiz)
        <details class="accordion">
            <summary>{{ $quiz['quiz_id'] }} · {{ $quiz['title'] }}</summary>
            <p>Pilihan pertama {{ $answers->get($quiz['quiz_id'])?->choice ?? '—' }}
                @if($assignment->show_discussion) · Jawaban benar {{ $quiz['correct_answer'] }} @endif
            </p>
            @if($assignment->show_discussion)<p>{{ $quiz['explanation'] }}</p>@endif
        </details>
    @endforeach
</section>
@endsection

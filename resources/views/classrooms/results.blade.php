@extends('layouts.app')
@section('title', 'Hasil siswa')

@section('content')
<header class="page-title split">
    <div><p class="eyebrow">Kelas {{ $assignment->classroom->name }}</p><h1>Hasil siswa</h1><p>{{ $assignment->name }} · Kasus {{ substr($assignment->case_id, 1) }}</p></div>
    <a class="button" href="{{ route('portal') }}">Kembali ke kelas</a>
</header>
@php
    $statusLabels = ['idle' => 'Belum mulai', 'progress' => 'Sedang mengerjakan', 'finished' => 'Selesai'];
    $endingLabels = ['good' => 'Baik', 'neutral' => 'Netral', 'bad' => 'Buruk'];
@endphp
<section class="panel stack compact">
    <div class="split">
        <h2>Daftar siswa</h2>
        <label class="filter" hidden>Status <select data-row-filter><option value="">Semua status</option>@foreach($statusLabels as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th scope="col">Siswa</th><th scope="col">Status</th><th scope="col">Nilai</th><th scope="col">Riwayat</th></tr></thead>
            <tbody>
            @forelse($rows as $row)
                <tr data-row-status="{{ $row['status'] }}">
                    <th scope="row">{{ $row['name'] }} @if($row['guest']) <span class="badge">Tamu</span> @endif</th>
                    <td><span class="badge {{ $row['status'] === 'finished' ? 'done' : ($row['status'] === 'progress' ? 'working' : '') }}">{{ $statusLabels[$row['status']] }}</span></td>
                    <td>{{ $row['score'] ?? '-' }}</td>
                    <td>
                        @if($row['history'])
                            <details><summary>{{ count($row['history']) }} percobaan</summary>
                                @foreach($row['history'] as $attempt)
                                    <section class="stack compact">
                                        <strong>Percobaan {{ $attempt['ordinal'] }} · {{ $attempt['score'] ?? 'Dalam proses' }} @if($attempt['ending']) · {{ $endingLabels[$attempt['ending']] }} @endif</strong>
                                        <p class="muted">Mulai {{ \Carbon\Carbon::parse($attempt['started_at'])->format('d/m/Y H:i:s') }}
                                            @if($attempt['finished_at'])
                                                · Selesai {{ \Carbon\Carbon::parse($attempt['finished_at'])->format('d/m/Y H:i:s') }}
                                                · {{ $attempt['duration_seconds'] }} detik
                                            @endif
                                            @if($attempt['timing_source'] === 'device') · Jam perangkat @endif
                                        </p>
                                        @if($attempt['answers'])
                                            <ul>@foreach($attempt['answers'] as $answer)
                                                <li>{{ $answer['quiz_id'] }} · {{ $answer['choice'] }} · {{ $answer['is_correct'] === null ? 'Belum dinilai' : ($answer['is_correct'] ? 'Benar' : 'Salah') }}
                                                    <span class="muted">· {{ \Carbon\Carbon::parse($answer['answered_at'])->format('H:i:s') }}</span>
                                                </li>
                                            @endforeach</ul>
                                        @endif
                                    </section>
                                @endforeach
                            </details>
                        @else - @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">Belum ada siswa di kelas ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@if($mistakes->isNotEmpty())
    <section class="panel stack compact">
        <h2>Soal yang sering salah</h2>
        <ul class="mistakes">@foreach($mistakes as $mistake)<li><strong>{{ $mistake->quiz_id }}</strong> · {{ $mistake->total }} jawaban salah</li>@endforeach</ul>
    </section>
@endif
@endsection

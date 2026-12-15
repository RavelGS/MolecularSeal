@extends('layouts.app')
@section('title', 'Hasil siswa')

@section('content')
@php
    $statusLabels = ['idle' => 'Belum mulai', 'progress' => 'Sedang mengerjakan', 'finished' => 'Selesai'];
    $endingLabels = ['good' => 'Baik', 'neutral' => 'Netral', 'bad' => 'Buruk'];
    $fmtDuration = function (?int $seconds): string {
        if ($seconds === null) return '-';
        $m = intdiv($seconds, 60);
        $s = $seconds % 60;
        return $m > 0 ? "{$m}m {$s}d" : "{$s}d";
    };
    $rowsCol = collect($rows);
    $totalStudents = $rowsCol->count();
    $finishedRows = $rowsCol->where('status', 'finished');
    $finishedCount = $finishedRows->count();
    $avgScore = $finishedCount > 0 ? round($finishedRows->avg('score'), 1) : null;
    $durations = $rowsCol->flatMap(fn ($r) => collect($r['history'])->pluck('duration_seconds'))->filter(fn ($v) => is_numeric($v));
    $avgDuration = $durations->isNotEmpty() ? (int) round($durations->avg()) : null;
@endphp

<header class="page-title split">
    <div>
        <p class="eyebrow">Kelas {{ $assignment->classroom->name }}</p>
        <h1>Hasil siswa</h1>
        <p>{{ $assignment->name }} · Kasus {{ substr($assignment->case_id, 1) }}</p>
    </div>
    <div class="actions">
        @if($totalStudents > 0)
            <button type="button" class="button small" data-export-csv="results-table" data-csv-filename="hasil-{{ \Illuminate\Support\Str::slug($assignment->name) }}.csv">Ekspor CSV</button>
        @endif
        <a class="button small" href="{{ route('portal') }}">&larr; Kembali ke kelas</a>
    </div>
</header>

<section class="kpi-strip" aria-label="Ringkasan hasil kelas">
    <div class="kpi-card">
        <span>Total peserta</span>
        <strong>{{ $totalStudents }}</strong>
    </div>
    <div class="kpi-card">
        <span>Sudah selesai</span>
        <strong>{{ $finishedCount }} <small class="muted">/ {{ $totalStudents }}</small></strong>
    </div>
    <div class="kpi-card">
        <span>Rata-rata nilai</span>
        <strong>{{ $avgScore !== null ? $avgScore : '-' }}</strong>
    </div>
    <div class="kpi-card">
        <span>Rata-rata durasi</span>
        <strong>{{ $fmtDuration($avgDuration) }}</strong>
    </div>
</section>

<section class="panel stack compact">
    <div class="split">
        <h2>Daftar siswa</h2>
        <label class="filter" hidden>Status
            <select data-row-filter>
                <option value="">Semua status</option>
                @foreach($statusLabels as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
    </div>
    <div class="table-wrap">
        <table id="results-table">
            <thead>
                <tr>
                    <th scope="col">Siswa</th>
                    <th scope="col">Status</th>
                    <th scope="col">Nilai</th>
                    <th scope="col">Riwayat</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($rows as $idx => $row)
                <tr data-row-status="{{ $row['status'] }}">
                    <th scope="row">{{ $row['name'] }} @if($row['guest']) <span class="badge">Tamu</span> @endif</th>
                    <td><span class="badge {{ $row['status'] === 'finished' ? 'done' : ($row['status'] === 'progress' ? 'working' : '') }}">{{ $statusLabels[$row['status']] }}</span></td>
                    <td><strong>{{ $row['score'] ?? '-' }}</strong></td>
                    <td data-csv="{{ count($row['history']) }} percobaan">
                        @if($row['history'])
                            <button type="button" class="button small" data-open-dialog="history-modal-{{ $idx }}">
                                Detail ({{ count($row['history']) }})
                            </button>
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>
                    <td>
                        <form method="post"
                              action="{{ $row['guest'] ? route('classes.guests.destroy', [$assignment->classroom, $row['id']]) : route('classes.students.destroy', [$assignment->classroom, $row['id']]) }}"
                              data-confirm="Keluarkan {{ $row['name'] }} dari kelas {{ $assignment->classroom->name }}?">
                            @csrf
                            @method('delete')
                            <button type="submit" class="button small danger">Keluarkan</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Belum ada siswa di kelas ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

@foreach($rows as $idx => $row)
    @if($row['history'])
        <dialog id="history-modal-{{ $idx }}" class="modal-dialog">
            <div class="split modal-head">
                <div>
                    <p class="eyebrow">Riwayat percobaan</p>
                    <h2>{{ $row['name'] }} @if($row['guest']) <span class="badge">Tamu</span> @endif</h2>
                </div>
                <form method="dialog"><button class="button small">Tutup</button></form>
            </div>
            <div class="stack compact">
                @foreach($row['history'] as $attempt)
                    <section class="panel stack compact" style="background:var(--paper);">
                        <div class="split">
                            <strong>Percobaan {{ $attempt['ordinal'] }} · Nilai {{ $attempt['score'] ?? 'Dalam proses' }}</strong>
                            @if($attempt['ending'])
                                <span class="badge {{ $attempt['ending'] === 'good' ? 'done' : ($attempt['ending'] === 'bad' ? 'wrong' : 'working') }}">Ending {{ $endingLabels[$attempt['ending']] }}</span>
                            @endif
                        </div>
                        <p class="muted">
                            Mulai {{ \Carbon\Carbon::parse($attempt['started_at'])->format('d/m/Y H:i:s') }}
                            @if($attempt['finished_at'])
                                · Selesai {{ \Carbon\Carbon::parse($attempt['finished_at'])->format('d/m/Y H:i:s') }}
                                · Durasi {{ $fmtDuration($attempt['duration_seconds']) }}
                            @endif
                            @if($attempt['timing_source'] === 'device') · Jam perangkat @endif
                        </p>
                        @if($attempt['answers'])
                            <div class="stack compact" style="gap:4px;">
                                @foreach($attempt['answers'] as $answer)
                                    <div class="split" style="font-size:.85rem; padding:4px 8px; background:var(--surface); border-radius:6px; border:1px solid var(--line);">
                                        <span><code>{{ $answer['quiz_id'] }}</code> · Pilihan <strong>{{ $answer['choice'] }}</strong> <span class="muted">· {{ \Carbon\Carbon::parse($answer['answered_at'])->format('H:i:s') }}</span></span>
                                        <span class="badge {{ $answer['is_correct'] === null ? '' : ($answer['is_correct'] ? 'done' : 'wrong') }}">
                                            {{ $answer['is_correct'] === null ? 'Belum dinilai' : ($answer['is_correct'] ? 'Benar' : 'Salah') }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>
                @endforeach
            </div>
        </dialog>
    @endif
@endforeach

@if($mistakes->isNotEmpty())
    <section class="panel stack compact">
        <h2>Soal yang sering salah</h2>
        <div class="actions">
            @foreach($mistakes as $mistake)
                <span class="badge wrong"><strong>{{ $mistake->quiz_id }}</strong> · {{ $mistake->total }} salah</span>
            @endforeach
        </div>
    </section>
@endif
@endsection

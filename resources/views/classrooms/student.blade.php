@extends('layouts.app')
@section('title', 'Ruang siswa')

@section('content')
<header class="page-title">
    <p class="eyebrow">Ruang siswa</p>
    <h1>Kelas saya</h1>
    <p>{{ auth()->user()->name }}</p>
</header>

<div class="room-grid">
    <div class="stack">
        @forelse($classes as $classroom)
            <section class="panel stack compact">
                <div class="split">
                    <h2>Kelas {{ $classroom->name }}</h2>
                    <span class="badge">{{ $classroom->assignments->count() }} tugas</span>
                </div>
                @forelse($classroom->assignments->sortByDesc('id') as $assignment)
                    @php
                        $latest = $assignment->attempts->first();
                        $closed = $assignment->due_on && today()->gt($assignment->due_on);
                        $dueSoon = $assignment->due_on && !$closed && today()->diffInDays($assignment->due_on) <= 2;
                    @endphp
                    <div class="row">
                        <div class="stack compact" style="gap:4px;">
                            <strong>{{ $assignment->name }}</strong>
                            <p class="muted">Kasus {{ substr($assignment->case_id, 1) }} · {{ $assignment->bookVersion->title }} · {{ $assignment->due_on?->format('d/m/Y') ?? 'Tanpa tenggat' }}</p>
                            <div class="actions" style="gap:5px;">
                                <span class="badge {{ $latest?->submitted_at ? 'done' : ($latest ? 'working' : '') }}">
                                    {{ $latest?->submitted_at ? 'Selesai' : ($latest ? 'Sedang mengerjakan' : 'Belum mulai') }}
                                </span>
                                @if($dueSoon && !$latest?->submitted_at)
                                    <span class="badge working">Tenggat dekat</span>
                                @elseif($closed && !$latest?->submitted_at)
                                    <span class="badge wrong">Tenggat lewat</span>
                                @endif
                            </div>
                        </div>
                        <div class="actions">
                            @foreach($assignment->attempts->whereNotNull('submitted_at') as $completed)
                                <a class="button small" href="{{ route('attempt.result', $completed) }}">Hasil {{ $completed->ordinal }}</a>
                            @endforeach
                            @if(!$closed && (!$latest || !$latest->submitted_at || $assignment->attempts->count() < $assignment->max_attempts))
                                <form method="post" action="{{ route('attempt.start', $assignment) }}">
                                    @csrf
                                    <button class="button primary small" type="submit">{{ !$latest ? 'Mulai' : ($latest->submitted_at ? 'Coba lagi' : 'Lanjutkan') }}</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="muted">Guru belum memberi tugas di kelas ini.</p>
                @endforelse
            </section>
        @empty
            <section class="panel stack compact">
                <h2>Belum ada kelas</h2>
                <p class="muted">Masukkan kode kelas yang dibagikan guru pada panel di samping untuk mulai mengerjakan tugas.</p>
            </section>
        @endforelse
    </div>

    <form class="panel stack compact" method="post" action="{{ route('classes.join') }}">
        @csrf
        <div>
            <p class="eyebrow">Akses cepat</p>
            <h2>Gabung kelas</h2>
        </div>
        <label>Kode kelas
            <input name="code" required maxlength="20" placeholder="MS-IPA2" autocomplete="off"
                   style="text-transform:uppercase; font-family:var(--mono); letter-spacing:.06em;">
        </label>
        <button class="button primary" type="submit">Gabung kelas</button>
    </form>
</div>
@endsection

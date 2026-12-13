@extends('layouts.app')
@section('title', 'Ruang siswa')

@section('content')
<header class="page-title"><p class="eyebrow">Ruang siswa</p><h1>Kelas saya</h1><p>{{ auth()->user()->name }}</p></header>
<div class="room-grid">
    <div class="stack">
        @forelse($classes as $classroom)
            <section class="panel stack">
                <h2>Kelas {{ $classroom->name }}</h2>
                @forelse($classroom->assignments->sortByDesc('id') as $assignment)
                    @php
                        $latest = $assignment->attempts->first();
                        $closed = $assignment->due_on && today()->gt($assignment->due_on);
                    @endphp
                    <div class="row">
                        <div>
                            <strong>{{ $assignment->name }}</strong>
                            <p class="muted">Kasus {{ substr($assignment->case_id, 1) }} · {{ $assignment->bookVersion->title }} · {{ $assignment->due_on?->format('d/m/Y') ?? 'Tanpa tenggat' }}</p>
                            <span class="badge {{ $latest?->submitted_at ? 'done' : ($latest ? 'working' : '') }}">{{ $latest?->submitted_at ? 'Selesai' : ($latest ? 'Sedang mengerjakan' : 'Belum mulai') }}</span>
                        </div>
                        <div class="actions">
                            @foreach($assignment->attempts->whereNotNull('submitted_at') as $completed)
                                <a class="button small" href="{{ route('attempt.result', $completed) }}">Hasil {{ $completed->ordinal }}</a>
                            @endforeach
                            @if(!$closed && (!$latest || !$latest->submitted_at || $assignment->attempts->count() < $assignment->max_attempts))
                                <form method="post" action="{{ route('attempt.start', $assignment) }}">
                                    @csrf<button class="button primary small" type="submit">{{ !$latest ? 'Mulai' : ($latest->submitted_at ? 'Coba lagi' : 'Lanjutkan') }}</button>
                                </form>
                            @elseif($closed)
                                <span class="muted">Tenggat lewat</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="muted">Guru belum memberi tugas.</p>
                @endforelse
            </section>
        @empty
            <section class="panel stack"><h2>Belum ada kelas</h2><p>Masukkan kode yang dibagikan guru.</p></section>
        @endforelse
    </div>
    <form class="panel stack" method="post" action="{{ route('classes.join') }}">
        @csrf<h2>Gabung kelas</h2>
        <label>Kode kelas <input name="code" required maxlength="20" placeholder="MS-IPA2" autocomplete="off"></label>
        <button class="button primary" type="submit">Gabung</button>
    </form>
</div>
@endsection

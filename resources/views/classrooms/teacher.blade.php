@extends('layouts.app')
@section('title', 'Ruang guru')

@section('content')
<header class="page-title split">
    <div><p class="eyebrow">Ruang guru</p><h1>Kelas dan tugas</h1><p>{{ auth()->user()->name }}</p></div>
</header>
<details class="panel accordion" @if($classes->isEmpty()) open @endif>
    <summary>Buat kelas</summary>
    <form method="post" action="{{ route('classes.store') }}" class="inline-form">
        @csrf
        <label>Nama kelas <input name="name" placeholder="XI IPA 3" required maxlength="80"></label>
        <button class="button primary" type="submit">Simpan kelas</button>
    </form>
</details>
<div class="stack">
    @forelse($classes as $classroom)
        <section class="panel stack">
            <div class="split">
                <div><p class="eyebrow">Kelas</p><h2>{{ $classroom->name }}</h2><p class="muted">{{ $classroom->students_count }} siswa · {{ $classroom->assignments->count() }} tugas</p></div>
                <form class="actions" method="post" action="{{ route('classes.rotate', $classroom) }}">
                    @csrf<label class="visually-hidden" for="code-{{ $classroom->id }}">Kode kelas</label>
                    <input class="class-code" id="code-{{ $classroom->id }}" value="{{ $classroom->code }}" readonly>
                    <button class="button small" type="submit">Ganti kode</button>
                </form>
            </div>
            <details class="accordion">
                <summary>Tambahkan mahasiswa</summary>
                <form class="inline-form" method="post" action="{{ route('classes.students.store', $classroom) }}">
                    @csrf
                    <label>Email akun <input name="email" type="email" required maxlength="255"></label>
                    <button class="button" type="submit">Tambahkan ke kelas</button>
                </form>
            </details>
            <div class="rows">
                @forelse($classroom->assignments->sortByDesc('id') as $assignment)
                    <div class="row">
                        <div><strong>{{ $assignment->name }}</strong><p class="muted">Kasus {{ substr($assignment->case_id, 1) }} · {{ $assignment->due_on?->format('d/m/Y') ?? 'Tanpa tenggat' }}</p></div>
                        <a class="button small" href="{{ route('assignments.results', $assignment) }}">Lihat hasil</a>
                    </div>
                @empty
                    <p class="muted">Belum ada tugas di kelas ini.</p>
                @endforelse
            </div>
            <details class="accordion task-form">
                <summary>Buat tugas</summary>
                <form class="fields" method="post" action="{{ route('assignments.store', $classroom) }}">
                    @csrf
                    <label class="wide">Nama tugas <input name="name" required maxlength="120"></label>
                    <label>Kasus <select name="case_id"><option value="K1">Kasus 1</option><option value="K2">Kasus 2</option></select></label>
                    <label>Versi buku <select name="book_version_id">@foreach($versions as $version)<option value="{{ $version->id }}">{{ $version->title }}</option>@endforeach</select></label>
                    <label>Tenggat <input type="date" name="due_on"></label>
                    <label>Jumlah percobaan <input type="number" name="max_attempts" min="1" max="5" value="1" required></label>
                    <label>Pembahasan <select name="show_discussion"><option value="1">Tampilkan setelah selesai</option><option value="0">Sembunyikan pada hasil tugas</option></select></label>
                    <div class="actions wide"><button class="button primary" type="submit">Simpan tugas</button></div>
                </form>
            </details>
        </section>
    @empty
        <p class="muted">Kelas dan tugas akan tampil di sini setelah dibuat.</p>
    @endforelse
</div>
@endsection

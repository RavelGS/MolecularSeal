@extends('layouts.app')
@section('title', 'Ruang guru')

@section('content')
<header class="page-title split">
    <div>
        <p class="eyebrow">Ruang guru</p>
        <h1>Kelas dan tugas</h1>
        <p>{{ auth()->user()->name }}</p>
    </div>
    <button class="button primary" type="button" data-open-dialog="create-class-modal">+ Buat kelas</button>
</header>

<dialog id="create-class-modal" class="modal-dialog compact-modal">
    <div class="split modal-head">
        <div>
            <p class="eyebrow">Kelas baru</p>
            <h2>Buat kelas</h2>
        </div>
        <form method="dialog"><button class="button small">Tutup</button></form>
    </div>
    <form method="post" action="{{ route('classes.store') }}" class="stack compact">
        @csrf
        <label>Nama kelas
            <input name="name" placeholder="Contoh: XI IPA 3 atau Blok Hemostasis A" required maxlength="80">
        </label>
        <div class="actions">
            <button class="button primary" type="submit">Simpan kelas</button>
        </div>
    </form>
</dialog>

@if($classes->isEmpty())
    <section class="panel stack">
        <h2>Belum ada kelas</h2>
        <p class="muted">Buat kelas pertama Anda untuk mendapatkan kode kelas dan menugaskan kasus Molecular Seal.</p>
        <form method="post" action="{{ route('classes.store') }}" class="inline-form">
            @csrf
            <label>Nama kelas <input name="name" placeholder="XI IPA 3" required maxlength="80"></label>
            <button class="button primary" type="submit">Simpan kelas</button>
        </form>
    </section>
@else
    <div class="stack">
        @foreach($classes as $classroom)
            <section class="panel stack compact">
                <div class="split">
                    <div>
                        <p class="eyebrow">Kelas</p>
                        <h2>{{ $classroom->name }}</h2>
                        <p class="muted">{{ $classroom->students_count }} mahasiswa · {{ $classroom->guests_count ?? 0 }} tamu · {{ $classroom->assignments->count() }} tugas</p>
                    </div>
                    <div class="actions">
                        <div class="class-code-box">
                            <label class="visually-hidden" for="code-{{ $classroom->id }}">Kode kelas</label>
                            <input class="class-code" id="code-{{ $classroom->id }}" value="{{ $classroom->code }}" readonly>
                            <button class="button small" type="button" data-copy-target="code-{{ $classroom->id }}">Salin</button>
                        </div>
                        <form method="post" action="{{ route('classes.rotate', $classroom) }}"
                              data-confirm="Ganti kode kelas {{ $classroom->name }}? Kode lama tidak lagi bisa dipakai untuk bergabung.">
                            @csrf
                            <button class="button small" type="submit">Ganti kode</button>
                        </form>
                    </div>
                </div>

                <div class="split" style="padding-top:4px;">
                    <span class="eyebrow" style="color:var(--muted);">Daftar penugasan</span>
                    <div class="actions">
                        <button class="button small" type="button" data-open-dialog="roster-modal-{{ $classroom->id }}">Peserta ({{ $classroom->students_count + ($classroom->guests_count ?? 0) }})</button>
                        <button class="button small" type="button" data-open-dialog="student-modal-{{ $classroom->id }}">+ Mahasiswa</button>
                        <button class="button primary small" type="button" data-open-dialog="task-modal-{{ $classroom->id }}">+ Buat tugas</button>
                    </div>
                </div>

                <div class="rows">
                    @forelse($classroom->assignments->sortByDesc('id') as $assignment)
                        <div class="row">
                            <div>
                                <strong>{{ $assignment->name }}</strong>
                                <p class="muted">Kasus {{ substr($assignment->case_id, 1) }} · {{ $assignment->due_on?->format('d/m/Y') ?? 'Tanpa tenggat' }} · Maks. {{ $assignment->max_attempts }}× coba</p>
                            </div>
                            <a class="button small" href="{{ route('assignments.results', $assignment) }}">Lihat hasil</a>
                        </div>
                    @empty
                        <p class="muted">Belum ada tugas di kelas ini. Klik <strong>+ Buat tugas</strong> untuk menambahkan.</p>
                    @endforelse
                </div>
            </section>

            <dialog id="roster-modal-{{ $classroom->id }}" class="modal-dialog">
                <div class="split modal-head">
                    <div>
                        <p class="eyebrow">{{ $classroom->name }}</p>
                        <h2>Daftar peserta kelas</h2>
                    </div>
                    <form method="dialog"><button class="button small">Tutup</button></form>
                </div>
                <div class="stack compact">
                    @if($classroom->students->isEmpty() && $classroom->guests->isEmpty())
                        <p class="muted">Belum ada mahasiswa maupun tamu di kelas ini.</p>
                    @else
                        <div class="rows">
                            @foreach($classroom->students as $student)
                                <div class="row">
                                    <div>
                                        <strong>{{ $student->name }}</strong>
                                        <p class="muted">{{ $student->email }}</p>
                                    </div>
                                    <form method="post" action="{{ route('classes.students.destroy', [$classroom, $student]) }}"
                                          data-confirm="Keluarkan {{ $student->name }} dari kelas {{ $classroom->name }}?">
                                        @csrf
                                        @method('delete')
                                        <button type="submit" class="button small danger">Keluarkan</button>
                                    </form>
                                </div>
                            @endforeach
                            @foreach($classroom->guests as $guest)
                                <div class="row">
                                    <div class="actions" style="gap:7px;">
                                        <strong>{{ $guest->name }}</strong>
                                        <span class="badge">Tamu</span>
                                    </div>
                                    <form method="post" action="{{ route('classes.guests.destroy', [$classroom, $guest]) }}"
                                          data-confirm="Hapus tamu {{ $guest->name }} beserta percobaannya dari kelas {{ $classroom->name }}?">
                                        @csrf
                                        @method('delete')
                                        <button type="submit" class="button small danger">Keluarkan</button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </dialog>

            <dialog id="student-modal-{{ $classroom->id }}" class="modal-dialog compact-modal">
                <div class="split modal-head">
                    <div>
                        <p class="eyebrow">{{ $classroom->name }}</p>
                        <h2>Tambahkan mahasiswa</h2>
                    </div>
                    <form method="dialog"><button class="button small">Tutup</button></form>
                </div>
                <form class="stack compact" method="post" action="{{ route('classes.students.store', $classroom) }}">
                    @csrf
                    <p class="muted">Tambahkan akun mahasiswa terdaftar menggunakan alamat email, atau bagikan kode <code>{{ $classroom->code }}</code>.</p>
                    <label>Email akun mahasiswa <input name="email" type="email" placeholder="mahasiswa@telkomuniversity.ac.id" required maxlength="255"></label>
                    <div class="actions"><button class="button primary" type="submit">Tambahkan ke kelas</button></div>
                </form>
            </dialog>

            <dialog id="task-modal-{{ $classroom->id }}" class="modal-dialog">
                <div class="split modal-head">
                    <div>
                        <p class="eyebrow">{{ $classroom->name }}</p>
                        <h2>Buat tugas baru</h2>
                    </div>
                    <form method="dialog"><button class="button small">Tutup</button></form>
                </div>
                <form class="fields" method="post" action="{{ route('assignments.store', $classroom) }}">
                    @csrf
                    <label class="wide">Nama tugas <input name="name" placeholder="Contoh: Kuis Hemostasis Kasus 1" required maxlength="120"></label>
                    <label>Kasus <select name="case_id"><option value="K1">Kasus 1</option><option value="K2">Kasus 2</option></select></label>
                    <label>Versi buku <select name="book_version_id">@foreach($versions as $version)<option value="{{ $version->id }}">{{ $version->title }}</option>@endforeach</select></label>
                    <label>Tenggat <input type="date" name="due_on"></label>
                    <label>Jumlah percobaan <input type="number" name="max_attempts" min="1" max="5" value="1" required></label>
                    <label class="wide">Pembahasan <select name="show_discussion"><option value="1">Tampilkan setelah selesai</option><option value="0">Sembunyikan pada hasil tugas</option></select></label>
                    <div class="actions wide"><button class="button primary" type="submit">Simpan tugas</button></div>
                </form>
            </dialog>
        @endforeach
    </div>
@endif
@endsection

<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\ClassroomGuest;
use App\Models\Attempt;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Assessment
{
    public function start(Assignment $assignment, User $student): Attempt
    {
        abort_unless($student->role === 'student' && $assignment->classroom->students()->whereKey($student->id)->exists(), 403);

        return DB::transaction(function () use ($assignment, $student): Attempt {
            $locked = Assignment::query()->lockForUpdate()->findOrFail($assignment->id);
            $attempts = $locked->attempts()->where('user_id', $student->id);
            $current = (clone $attempts)->whereNull('submitted_at')->first();
            if ($current) {
                return $current;
            }

            $this->checkDeadline($locked);
            $ordinal = $attempts->count() + 1;
            if ($ordinal > $locked->max_attempts) {
                throw ValidationException::withMessages(['attempt' => 'Batas percobaan tugas sudah tercapai.']);
            }

            return $locked->attempts()->create(['user_id' => $student->id, 'ordinal' => $ordinal, 'started_at' => now()]);
        });
    }

    public function recordStart(Assignment $assignment, User|ClassroomGuest $participant, string $sessionId, ?string $startedAt = null): Attempt
    {
        if ($participant instanceof ClassroomGuest) {
            abort_unless($participant->class_id === $assignment->class_id, 403);
            $identity = ['classroom_guest_id' => $participant->id];
        } else {
            abort_unless($participant->role === 'student' && $assignment->classroom->students()->whereKey($participant->id)->exists(), 403);
            $identity = ['user_id' => $participant->id];
        }

        return DB::transaction(function () use ($assignment, $identity, $sessionId, $startedAt): Attempt {
            $locked = Assignment::query()->lockForUpdate()->findOrFail($assignment->id);
            $attempt = Attempt::query()->lockForUpdate()->find($sessionId);
            $col = array_key_first($identity);
            if ($attempt) {
                abort_if($attempt->{$col} !== $identity[$col] || $attempt->assignment_id !== $locked->id, 409, 'ID sesi sudah dipakai.');

                return $attempt;
            }

            $owned = $locked->attempts()->where($identity);
            $existingOpen = (clone $owned)->whereNull('submitted_at')->first();
            if ($existingOpen) {
                return $existingOpen;
            }

            $this->checkDeadline($locked);
            $ordinal = $owned->count() + 1;
            if ($ordinal > $locked->max_attempts) {
                throw ValidationException::withMessages(['attempt' => 'Batas percobaan tugas sudah tercapai.']);
            }

            $start = $startedAt ? $this->deviceTime($startedAt) : CarbonImmutable::now();
            if ($start->lt($locked->created_at)) {
                $start = CarbonImmutable::parse($locked->created_at);
            }
            if ($start->gt(now()->addMinutes(5))) {
                $start = CarbonImmutable::now();
            }

            $attempt = new Attempt($identity + [
                'assignment_id' => $locked->id,
                'ordinal' => $ordinal,
                'started_at' => $start,
            ]);
            $attempt->id = $sessionId;
            $attempt->save();

            return $attempt;
        });
    }

    public function required(Assignment $assignment): Collection
    {
        $catalog = $assignment->bookVersion->catalog;
        $byPage = collect($catalog['quizzes'])->keyBy('book_page');

        return collect($catalog['cases'][$assignment->case_id]['required_sequence'])
            ->map(fn (int $page): array => $byPage->get($page));
    }

    public function record(Attempt $attempt, string $quizId, string $choice): string
    {
        return DB::transaction(function () use ($attempt, $quizId, $choice): string {
            $locked = Attempt::query()->lockForUpdate()->findOrFail($attempt->id);
            abort_if($locked->submitted_at, 409, 'Sesi ini sudah selesai.');
            $this->checkDeadline($locked->assignment);

            return $this->keepFirst($locked, $quizId, $choice, now());
        });
    }

    public function submit(Attempt $attempt, array $answers): Attempt
    {
        return DB::transaction(function () use ($attempt, $answers): Attempt {
            $locked = Attempt::query()->lockForUpdate()->findOrFail($attempt->id);
            if ($locked->submitted_at) {
                return $locked;
            }

            $assignment = $locked->assignment;
            $this->checkDeadline($assignment);
            foreach ($answers as $quizId => $choice) {
                $this->keepFirst($locked, (string) $quizId, $choice, now());
            }

            return $this->finalize($locked, now(), 'server');
        });
    }

    public function sync(Assignment $assignment, User|ClassroomGuest $participant, array $payload): Attempt
    {
        if ($participant instanceof ClassroomGuest) {
            abort_unless($participant->class_id === $assignment->class_id, 403);
            $identity = ['classroom_guest_id' => $participant->id];
        } else {
            abort_unless($participant->role === 'student' && $assignment->classroom->students()->whereKey($participant->id)->exists(), 403);
            $identity = ['user_id' => $participant->id];
        }

        return DB::transaction(function () use ($assignment, $identity, $payload): Attempt {
            $locked = Assignment::query()->lockForUpdate()->findOrFail($assignment->id);
            $attempt = Attempt::query()->lockForUpdate()->find($payload['sessionId']);
            $identityColumn = array_key_first($identity);
            abort_if($attempt && ($attempt->{$identityColumn} !== $identity[$identityColumn] || $attempt->assignment_id !== $locked->id), 409, 'ID sesi sudah dipakai.');
            if ($attempt?->submitted_at) {
                return $attempt;
            }

            if ($payload['book_version'] !== $locked->bookVersion->slug || $payload['case_id'] !== $locked->case_id) {
                throw ValidationException::withMessages(['book_version' => 'Versi buku atau kasus berbeda dari tugas.']);
            }
            $start = $attempt ? ($attempt->started_at ?? $attempt->created_at) : $this->deviceTime($payload['started_at']);
            $finish = $this->deviceTime($payload['finished_at']);
            // Toleransi selisih jam perangkat ringan (+/- 15 menit terhadap created_at/now) agar sinkronisasi HP tidak gagal 422
            if ($start->lt($locked->created_at) && $locked->created_at->diffInMinutes($start, true) <= 15) {
                $start = CarbonImmutable::parse($locked->created_at);
            }
            if ($finish->lt($start) && $start->diffInSeconds($finish, true) <= 60) {
                $finish = $start->addSeconds(1);
            }
            if ($finish->gt(now()->addMinutes(5)) && $finish->diffInMinutes(now(), true) <= 15) {
                $finish = CarbonImmutable::now();
            }
            if ($start->lt($locked->created_at) || $finish->lt($start) || $finish->gt(now()->addMinutes(5))
                || ($locked->due_on && $finish->gt($locked->due_on->copy()->endOfDay()))) {
                throw ValidationException::withMessages(['finished_at' => 'Waktu sesi berada di luar rentang tugas. Periksa jam perangkat.']);
            }
            if (!$attempt) {
                $owned = $locked->attempts()->where($identity);
                abort_if((clone $owned)->whereNull('submitted_at')->exists(), 409, 'Lanjutkan sesi tugas yang sudah aktif.');
                $ordinal = $owned->count() + 1;
                if ($ordinal > $locked->max_attempts) {
                    throw ValidationException::withMessages(['attempt' => 'Batas percobaan tugas sudah tercapai.']);
                }
                $attempt = new Attempt($identity + ['assignment_id' => $locked->id, 'ordinal' => $ordinal, 'started_at' => $start]);
                $attempt->id = $payload['sessionId'];
                $attempt->save();
            }
            foreach ($payload['answers'] as $answer) {
                $answeredAt = $this->deviceTime($answer['answered_at']);
                if ($answeredAt->lt($start) && $start->diffInMinutes($answeredAt, true) <= 15) {
                    $answeredAt = $start;
                } elseif ($answeredAt->gt($finish) && $answeredAt->diffInMinutes($finish, true) <= 15) {
                    $answeredAt = $finish;
                }
                if ($answeredAt->lt($start) || $answeredAt->gt($finish)) {
                    throw ValidationException::withMessages(['answers' => 'Waktu jawaban di luar rentang sesi.']);
                }
                $this->keepFirst($attempt, $answer['quiz_id'], $answer['choice'], $answeredAt);
            }
            if ($attempt->answers()->get()->contains(fn ($answer): bool => ($answer->answered_at ?? $answer->created_at)->gt($finish))) {
                throw ValidationException::withMessages(['finished_at' => 'Waktu selesai mendahului jawaban yang sudah tercatat.']);
            }

            return $this->finalize($attempt, $finish, 'device');
        });
    }

    private function finalize(Attempt $attempt, CarbonInterface $finish, string $source): Attempt
    {
        $assignment = $attempt->assignment;
        $required = $this->required($assignment);
        $recorded = $attempt->answers()->get()->keyBy('quiz_id');
        $missing = $required->pluck('quiz_id')->diff($recorded->keys());
        if ($missing->isNotEmpty()) {
            throw ValidationException::withMessages(['answers' => 'Lengkapi soal wajib: '.$missing->implode(', ').'.']);
        }

        $bank = collect($assignment->bookVersion->catalog['quizzes'])->keyBy('quiz_id');
        foreach ($recorded as $answer) {
            $answer->update(['is_correct' => $bank[$answer->quiz_id]['correct_answer'] === $answer->choice]);
        }
        $flags = $required->map(fn (array $quiz): bool => $recorded[$quiz['quiz_id']]->is_correct)->values();
        $correct = $flags->filter()->count();
        $conclusion = $flags->last();
        $ending = match (true) {
            $correct >= 8 && $conclusion && $flags[3] && $flags[4] => 'good',
            ($correct >= 6 && $conclusion) || $correct >= 8 => 'neutral',
            default => 'bad',
        };
        $attempt->update([
            'score' => (int) round($correct * 100 / $required->count()),
            'ending' => $ending,
            'ending_page' => $assignment->bookVersion->catalog['ending_pages'][$assignment->case_id][$ending],
            'finished_at' => $finish,
            'submitted_at' => now(),
            'timing_source' => $source,
        ]);

        return $attempt;
    }

    private function deviceTime(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value)->setTimezone(config('app.timezone'));
    }

    private function keepFirst(Attempt $attempt, string $quizId, string $choice, CarbonInterface $answeredAt): string
    {
        $assignment = $attempt->assignment;
        $quiz = collect($assignment->bookVersion->catalog['quizzes'])->firstWhere('quiz_id', $quizId);
        $inCase = $quiz && in_array($assignment->case_id, $quiz['required_for'], true);
        $practice = $quiz && !$quiz['required'] && in_array($quiz['case_scope'], ['Bersama', $assignment->case_id], true);
        if ((!$inCase && !$practice) || !in_array($choice, ['A', 'B', 'C'], true)) {
            throw ValidationException::withMessages(['answers' => "Pilihan untuk soal {$quizId} tidak tersedia pada kasus ini."]);
        }

        return $attempt->answers()->firstOrCreate(['quiz_id' => $quizId], ['choice' => $choice, 'answered_at' => $answeredAt])->choice;
    }

    private function checkDeadline(Assignment $assignment): void
    {
        if ($assignment->due_on && today()->gt($assignment->due_on)) {
            throw ValidationException::withMessages(['attempt' => 'Tenggat tugas sudah lewat.']);
        }
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attempt extends Model
{
    use HasUuids;

    protected $fillable = ['assignment_id', 'user_id', 'classroom_guest_id', 'ordinal', 'score', 'ending', 'ending_page',
        'submitted_at', 'started_at', 'finished_at', 'timing_source'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(AttemptAnswer::class);
    }

    public function timeline(): array
    {
        $start = $this->started_at ?? $this->created_at;
        $finish = $this->finished_at ?? $this->submitted_at;

        return [
            'started_at' => $start?->toIso8601String(),
            'finished_at' => $finish?->toIso8601String(),
            'duration_seconds' => $finish ? max(0, $finish->timestamp - $start->timestamp) : null,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'timing_source' => $this->timing_source ?? 'server',
        ];
    }

    public function answerLog(bool $revealCorrectness): array
    {
        return $this->answers->sortBy('id')->map(fn (AttemptAnswer $answer): array => [
            'quiz_id' => $answer->quiz_id,
            'choice' => $answer->choice,
            'answered_at' => ($answer->answered_at ?? $answer->created_at)?->toIso8601String(),
            'is_correct' => $revealCorrectness ? $answer->is_correct : null,
        ])->values()->all();
    }
}

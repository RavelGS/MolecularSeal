<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    protected $fillable = ['class_id', 'book_version_id', 'name', 'case_id', 'due_on', 'max_attempts', 'show_discussion'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'show_discussion' => 'boolean'];
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'class_id');
    }

    public function bookVersion(): BelongsTo
    {
        return $this->belongsTo(BookVersion::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classroom extends Model
{
    protected $table = 'classes';

    protected $fillable = ['teacher_id', 'name', 'code'];

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'class_memberships', 'class_id', 'user_id')->withTimestamps();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'class_id');
    }

    public function guests(): HasMany
    {
        return $this->hasMany(ClassroomGuest::class, 'class_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookVersion extends Model
{
    public const MS60_EBOOK = 'ms60-ebook';

    protected $fillable = ['slug', 'title', 'status', 'assignable', 'catalog'];

    protected $hidden = ['catalog'];

    protected function casts(): array
    {
        return ['catalog' => 'array', 'assignable' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function pages(): HasMany
    {
        return $this->hasMany(BookPage::class)->orderBy('number');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }
}

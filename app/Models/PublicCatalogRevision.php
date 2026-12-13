<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class PublicCatalogRevision extends Model
{
    protected $fillable = ['revision', 'book_version_id', 'content_hash', 'payload', 'published_at'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Revisi terbit terkunci.'));
        static::deleting(fn () => throw new LogicException('Revisi terbit terkunci.'));
    }
}

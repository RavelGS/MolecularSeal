<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PublicCatalogCase extends Model
{
    protected $fillable = ['case_key', 'book_version_id'];

    public function getRouteKeyName(): string
    {
        return 'case_key';
    }

    public function edition(): BelongsTo
    {
        return $this->belongsTo(BookVersion::class, 'book_version_id');
    }

    public function current(): BelongsTo
    {
        return $this->belongsTo(PublicCatalogRevision::class, 'published_revision_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PublicCatalogRevision::class, 'case_id');
    }
}

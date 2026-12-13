<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookPage extends Model
{
    protected $fillable = ['number', 'title', 'image_path', 'width', 'height', 'frame', 'links'];

    protected function casts(): array
    {
        return ['frame' => 'array', 'links' => 'array'];
    }
}

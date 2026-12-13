<?php

namespace Database\Seeders;

use App\Models\BookVersion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = json_decode(file_get_contents(resource_path('book/catalog.json')), true, flags: JSON_THROW_ON_ERROR);
        $pages = json_decode(file_get_contents(resource_path('book/pages.json')), true, flags: JSON_THROW_ON_ERROR);
        $latest = BookVersion::firstOrCreate(['slug' => $catalog['content_version']], [
            'title' => 'Edisi ringkas · 48 halaman', 'status' => 'published', 'catalog' => $catalog,
        ]);
        $markers = BookVersion::firstOrCreate(['slug' => 'marker-unity-prototipe'], [
            'title' => 'Marker Unity · prototipe', 'status' => 'published', 'assignable' => false,
        ]);
        $this->seedPages($latest, $pages['assets']);
        $this->seedPages($markers, $pages['markers']);
    }

    private function seedPages(BookVersion $version, array $pages): void
    {
        $disk = Storage::disk('local');
        foreach ($pages as $attributes) {
            $file = $attributes['file'];
            unset($attributes['file']);
            $path = 'books/source/'.$file;
            if (!$disk->exists($path) && !$disk->put($path, file_get_contents(resource_path('book/images/'.$file)))) {
                throw new RuntimeException("Gambar buku gagal disalin: {$file}");
            }
            $version->pages()->firstOrCreate(['number' => $attributes['number']], $attributes + ['image_path' => $path]);
        }
    }
}

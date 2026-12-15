<?php

namespace Database\Seeders;

use App\Models\BookVersion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class Ms60EbookSeeder extends Seeder
{
    public function run(): void
    {
        $connection = config('database.connections.mysql');
        $localMariaDb = app()->environment('local') && config('database.default') === 'mysql'
            && in_array($connection['host'], ['127.0.0.1', 'localhost'], true)
            && $connection['database'] === 'molecular_seal' && empty($connection['url']);
        $testPath = realpath(storage_path('framework/testing/catalog-ms60.sqlite'));
        $testSqlite = app()->environment('catalogtest') && config('database.default') === 'sqlite'
            && $testPath && realpath(config('database.connections.sqlite.database')) === $testPath;
        $productionImport = app()->environment('production') && config('database.default') === 'mysql'
            && getenv('MS60_EBOOK_IMPORT') === '1';
        if (!$localMariaDb && !$testSqlite && !$productionImport) {
            throw new RuntimeException('Gunakan MariaDB lokal, SQLite katalog uji, atau impor production dengan MS60_EBOOK_IMPORT=1.');
        }
        $disk = Storage::disk('local');
        $manifest = $disk->get('books/ms60-ebook/pages.json');
        if ($manifest === null) {
            throw new RuntimeException('Ekspor PPTX dahulu dengan scripts/export-ms60-ebook.ps1.');
        }
        $pages = json_decode($manifest, true, flags: JSON_THROW_ON_ERROR);
        if (array_column($pages, 'number') !== range(0, 60)
            || array_sum(array_map(fn (array $page): int => count($page['links']), $pages)) < 235) {
            throw new RuntimeException('E-book harus memuat sampul, halaman 1–60, dan minimal 235 tautan.');
        }
        foreach ($pages as $i => $page) {
            $path = "books/ms60-ebook/{$page['number']}.png";
            $info = $disk->exists($path) ? getimagesize($disk->path($path)) : false;
            if (!$info || $info[2] !== IMAGETYPE_PNG) {
                throw new RuntimeException("Gambar tidak tersedia atau tidak valid: {$path}.");
            }
            $pages[$i] += ['width' => $info[0], 'height' => $info[1], 'image_path' => $path, 'frame' => [0, 0, 1, 1]];
        }

        DB::transaction(function () use ($pages): void {
            $edition = BookVersion::firstOrCreate(['slug' => BookVersion::MS60_EBOOK], [
                'title' => 'MS60 · Refactor Navigasi', 'status' => 'published',
                'assignable' => false,
                'catalog' => ['reader_entry' => 0, 'source' => 'Molecular Seal MS60 - Refactor Navigasi.pptx'],
            ]);
            if ($edition->assignable || $edition->status !== 'published') {
                throw new RuntimeException('Identitas edisi e-book sudah dipakai oleh edisi lain.');
            }
            foreach ($pages as $page) {
                $edition->pages()->updateOrCreate(['number' => $page['number']], $page);
            }
        });
        $linkCount = array_sum(array_map(fn (array $page): int => count($page['links']), $pages));
        $this->command->info("MS60 terpasang: sampul, 60 halaman, {$linkCount} tautan.");
    }
}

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

        $catalog = json_decode(file_get_contents(resource_path('book/catalog.json')), true, flags: JSON_THROW_ON_ERROR);
        $baseRouting = collect($catalog['routing_pages'] ?? [])->keyBy('page_number');
        $routing60 = [];
        foreach ($pages as $page) {
            $num = $page['number'];
            $base = $baseRouting->get($num);
            $pageType = match (true) {
                in_array($num, [41, 42, 43, 52], true) => 'ending',
                in_array($num, [46, 47, 48], true) => 'pembahasan',
                $base !== null => $base['page_type'],
                default => 'adegan',
            };
            $routing60[] = [
                'page_number' => $num,
                'page_type' => $pageType,
                'case_scope' => $base['case_scope'] ?? 'Bersama',
                'title' => $page['title'],
                'navigation' => array_map(fn (array $link): array => [
                    'target' => $link[0],
                    'label' => $link[1],
                    'detail' => "Buka halaman {$link[0]}",
                ], $page['links']),
                'ar_asset_id' => $base['ar_asset_id'] ?? '',
            ];
        }
        $catalog['content_version'] = BookVersion::MS60_EBOOK;
        $catalog['reader_entry'] = 0;
        $catalog['source'] = 'Molecular Seal MS60 - Refactor Navigasi.pptx';
        $catalog['routing_pages'] = $routing60;

        DB::transaction(function () use ($pages, $catalog): void {
            $edition = BookVersion::updateOrCreate(['slug' => BookVersion::MS60_EBOOK], [
                'title' => 'MS60 · Refactor Navigasi',
                'status' => 'published',
                'assignable' => true,
                'catalog' => $catalog,
            ]);
            foreach ($pages as $page) {
                $edition->pages()->updateOrCreate(['number' => $page['number']], $page);
            }
        });
        $linkCount = array_sum(array_map(fn (array $page): int => count($page['links']), $pages));
        $this->command->info("MS60 terpasang: sampul, 60 halaman, {$linkCount} tautan.");
    }
}

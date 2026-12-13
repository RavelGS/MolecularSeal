<?php

use App\Models\BookVersion;
use App\Models\PublicCatalogCase;
use App\Models\User;
use App\Services\CatalogDraft;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (!$app->environment('catalogtest') || config('database.default') !== 'sqlite'
    || realpath(config('database.connections.sqlite.database')) !== realpath(storage_path('framework/testing/catalog-ms60.sqlite'))) {
    throw new RuntimeException('Gunakan tests/Postman/local.ps1 pada SQLite khusus katalog.');
}
$disk = Storage::disk('local');
$drafts = json_decode($disk->get('ms60-test/drafts.json'), true, flags: JSON_THROW_ON_ERROR);
DB::transaction(function () use ($disk, $drafts): void {
    $book = BookVersion::create(['slug' => 'ms60-verifikasi', 'title' => 'MS60 Verifikasi Kasus',
        'status' => 'practice', 'assignable' => false, 'catalog' => ['markers' => ['AN01' => 5, 'AN02' => 11], 'drafts' => $drafts]]);
    foreach ($drafts as $key => $draft) {
        app(CatalogDraft::class)->validate($draft, $book);
        PublicCatalogCase::create(['case_key' => $key, 'book_version_id' => $book->id]);
        foreach ($draft['pages'] as $page) {
            $n = $page['number'];
            $path = "ms60-test/{$n}.png";
            [$width, $height] = getimagesize($disk->path($path));
            $book->pages()->firstOrCreate(['number' => $n], [
                'title' => $page['title'], 'image_path' => $path, 'width' => $width,
                'height' => $height, 'frame' => [0, 0, 1, 1], 'links' => [],
            ]);
        }
        echo $key.' '.count($draft['pages'])." pages\n";
    }
    foreach (['editor', 'teacher', 'student', 'admin'] as $role) {
        User::create(['role' => $role, 'name' => $role, 'email' => $role.'@ms60.test', 'password' => 'Dummy-MS60-Only!']);
    }
});

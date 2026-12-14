<?php

use App\Models\BookVersion;
use App\Models\PublicCatalogCase;
use App\Services\CatalogDraft;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
require __DIR__.'/manifest-contract.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$expected = realpath(storage_path('framework/testing/catalog-ms60.sqlite'));
if (!$app->environment('catalogtest') || config('database.default') !== 'sqlite' || !$expected
    || realpath(config('database.connections.sqlite.database')) !== $expected) {
    throw new RuntimeException('Gunakan SQLite khusus katalog melalui tests/Postman/local.ps1.');
}
$source = json_decode(file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR);
if ($source['issues']) {
    throw new RuntimeException('Impor dihentikan. Tinjau issues dalam hasil ekstraksi sebelum memuat ke Laravel.');
}
assert_manifest_contract($source);

DB::transaction(function () use ($source): void {
    $edition = BookVersion::firstOrCreate(['slug' => 'ms60-refactor-navigasi'], [
        'status' => 'practice', 'assignable' => false, 'title' => 'MS60 Refactor Navigasi',
        'catalog' => ['drafts' => [], 'markers' => [], 'imported_cases' => [], 'source' => [
            'filename' => $source['filename'], 'version' => $source['version'],
            'sha256' => $source['sha256'], 'quizzes' => $source['quizzes'],
        ]],
    ]);
    $edition = BookVersion::lockForUpdate()->findOrFail($edition->id);
    $catalog = $edition->catalog;
    if ($edition->status !== 'practice' || $edition->assignable || ($catalog['source']['sha256'] ?? null) !== $source['sha256']) {
        throw new RuntimeException('Identitas edisi tidak cocok dengan impor. Gunakan edisi baru.');
    }
    foreach ($source['cases'] as $key => $draft) {
        if (isset($catalog['imported_cases'][$key])) {
            echo "Lewati {$key}: sudah diimpor.\n";
            continue;
        }
        $catalog['drafts'][$key] = app(CatalogDraft::class)->validate($draft, $edition);
        PublicCatalogCase::create(['case_key' => $key, 'book_version_id' => $edition->id]);
        $catalog['imported_cases'][$key] = true;
        echo "Impor {$key}: ".count($draft['pages'])." halaman, 9 penempatan AR.\n";
    }
    $edition->update(['catalog' => $catalog]);
});

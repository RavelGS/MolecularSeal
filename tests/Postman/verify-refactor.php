<?php
use App\Models\PublicCatalogCase;
use App\Services\PublishCatalogCase;
use App\Models\BookVersion;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
if (!$app->environment('catalogtest') || config('database.default') !== 'sqlite') {
    throw new RuntimeException('Expected isolated catalog database');
}
$source = json_decode(file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR);
$key = 'ms60-refactor-k1';
$draft = $source['cases'][$key];
$root = '/api/catalog/v1/cases';
$copy = 'ms60-refactor-smoke-'.bin2hex(random_bytes(4));
$assert = function (bool $condition, string $message): void {
    if (!$condition) { throw new RuntimeException($message); }
};
$call = function (string $method, string $path, array $body, int $status) use ($kernel, $assert): array {
    $request = Request::create($path, $method, [], [], [], ['CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
    $response = $kernel->handle($request);
    $assert($response->getStatusCode() === $status, "$method $path: ".$response->getStatusCode().' '.$response->getContent());
    return json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
};
$assert(!in_array($key, array_column($call('GET', $root, [], 200)['data'], 'id'), true), 'Draft leaked');
$call('GET', "$root/$key/revisions/1", [], 404);
$call('GET', "$root/ms60-refactor-k2/revisions/1", [], 404);
$edition = BookVersion::where('slug', 'ms60-refactor-navigasi')->firstOrFail();
$catalog = $edition->catalog;
$catalog['drafts'][$copy] = $catalog['drafts'][$key];
$edition->update(compact('catalog'));
$record = PublicCatalogCase::create(['case_key' => $copy, 'book_version_id' => $edition->id]);
try {
    $app->make(PublishCatalogCase::class)->publish($record);
    $manifest = $call('GET', $root, [], 200)['data'];
    $assert(in_array($copy, array_column($manifest, 'id'), true), 'Published copy missing');
    $payload = $call('GET', "$root/$copy/revisions/1", [], 200)['data'];
    foreach ($draft['pages'] as $i => $page) {
        $assert($payload['pages'][$i] == ($page + ['image' => null]), "Content differs on {$page['id']}");
    }
    $assert(array_column($payload['pages'], 'image_key') === array_column($draft['pages'], 'image_key')
        && count($draft['pages']) === 58, 'image_key 58 halaman berbeda dari hasil ekstraksi');
    $placements = array_values(array_filter(array_column($payload['pages'], 'ar')));
    $assert(count($placements) === 9 && count(array_unique(array_column($placements, 'placement_id'))) === 9,
        'Penempatan AR ganda atau tidak lengkap pada paket');
    $assert($payload['title'] === $draft['title'] && $payload['synopsis'] === $draft['synopsis']
        && $payload['entry_page_id'] === $draft['entry_page_id'], 'Case metadata differs');
    echo "HTTP kernel: 58 pages, 58 image_key, 9 AR placements, all quiz fields and routes equal PPTX extraction.\n";
} finally {
    PublicCatalogCase::whereKey($record->id)->update(['published_revision_id' => null]);
    unset($catalog['drafts'][$copy]);
    $edition->update(compact('catalog'));
}
$call('GET', "$root/$copy/revisions/1", [], 404);
echo "Private originals and withdrawn copy return 404.\n";


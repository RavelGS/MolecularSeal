<?php

namespace App\Http\Controllers;

use App\Models\PublicCatalogCase;
use App\Models\PublicCatalogRevision;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicCatalogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = PublicCatalogRevision::query()->join('public_catalog_cases as c', 'c.published_revision_id', '=', 'public_catalog_revisions.id')
            ->select('public_catalog_revisions.*')->orderBy('c.case_key')->get()
            ->map(function (PublicCatalogRevision $record): array {
                $data = $record->payload;
                $entry = collect($data['pages'])->firstWhere('id', '===', $data['entry_page_id']);

                return Arr::only($data, ['id', 'title', 'synopsis', 'book_version', 'entry_page_id', 'revision']) + [
                    'entry_page_number' => $entry['number'], 'entry_page_label' => $entry['label'],
                    'entry_quiz_id' => $entry['quizzes'][0]['id'] ?? null,
                    'updated_at' => $record->published_at->utc()->toIso8601ZuluString(),
                    'package_url' => route('api.catalog.package', [$data['id'], $data['revision']], false),
                ];
            });
        $response = response()->json(['schema_version' => 1, 'data' => $items]);
        $response->setEtag(hash('sha256', $response->getContent()))->setPublic()->setMaxAge(0)->isNotModified($request);

        return $response;
    }

    public function package(string $caseId, string $revision): JsonResponse
    {
        return response()->json(['schema_version' => 1, 'data' => $this->payload($caseId, $revision)])
            ->header('Cache-Control', 'public, no-cache');
    }

    public function image(Request $request, string $caseId, string $revision, string $pageId): BinaryFileResponse
    {
        $payload = $this->payload($caseId, $revision);
        $image = collect($payload['pages'])->firstWhere('id', '===', $pageId)['image'] ?? null;
        abort_unless($image, 404);
        $path = Storage::disk('local')->path('catalog-media/'.$image['sha256']);
        abort_unless(is_file($path), 404);
        $response = response()->file($path, [
            'Content-Type' => image_type_to_mime_type(getimagesize($path)[2]),
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'public, no-cache',
        ]);
        $response->setEtag($image['sha256'])->isNotModified($request);

        return $response;
    }

    private function payload(string $caseId, string $revision): array
    {
        $case = PublicCatalogCase::where('case_key', $caseId)->whereNotNull('published_revision_id')->firstOrFail();
        abort_unless($case->case_key === $caseId, 404);

        return $case->revisions()->where('revision', $revision)->firstOrFail()->payload;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\BookVersion;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookController extends Controller
{
    public function index(): RedirectResponse
    {
        $version = BookVersion::where('status', 'published')->where(fn ($query) => $query->where('slug', BookVersion::MS60_EBOOK)->orWhere('assignable', true))
            ->orderByRaw('case when slug = ? then 0 else 1 end', [BookVersion::MS60_EBOOK])->oldest('id')->firstOrFail();

        return redirect()->route('book.show', [$version, $version->catalog['reader_entry'] ?? 5]);
    }

    public function show(BookVersion $version, int $number): View
    {
        abort_unless($version->status === 'published', 404);
        $page = $version->pages()->where('number', $number)->first();
        $versions = BookVersion::where('status', 'published')->orderByRaw('case when slug = ? then 0 else 1 end', [BookVersion::MS60_EBOOK])->orderByDesc('assignable')->orderBy('id')->get();
        $numbers = $version->pages()->pluck('number');

        return view('book.reader', compact('version', 'page', 'number', 'versions', 'numbers'));
    }

    public function image(Request $request, BookVersion $version, int $number): BinaryFileResponse
    {
        $api = $request->routeIs('api.book.image');
        abort_unless($api
            ? ($version->status === 'published' && $version->assignable && !$this->hiddenPages($version)->contains($number))
            : ($version->status === 'published' || $request->user()?->role === 'editor'), 404);

        return $this->pageImage($version, $number, !$api && $version->status === 'published');
    }

    public function assignmentImage(BookVersion $version, int $number): BinaryFileResponse
    {
        abort_unless($version->status === 'published' && $version->assignable && !$this->hiddenPages($version)->contains($number), 404);

        return $this->pageImage($version, $number, false);
    }

    private function pageImage(BookVersion $version, int $number, bool $public): BinaryFileResponse
    {
        $page = $version->pages()->where('number', $number)->firstOrFail();
        $disk = Storage::disk('local');
        abort_unless($disk->exists($page->image_path), 404);

        return response()->file($disk->path($page->image_path), [
            'Cache-Control' => $public ? 'public, max-age=3600' : 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function cases(BookVersion $version): JsonResponse
    {
        abort_unless($version->status === 'published' && $version->assignable, 404);
        $cases = collect($version->catalog['cases'])->map(fn (array $case, string $id): array => $this->caseSummary($version, $case, $id))->values();

        return response()->json(['data' => ['book_version' => $version->slug, 'cases' => $cases]]);
    }

    public function caseDetail(BookVersion $version, string $caseId): JsonResponse
    {
        return $this->casePack($version, $caseId, fn (int $number): string => route('api.book.image', [$version, $number]));
    }

    public function guestCase(Assignment $assignment): JsonResponse
    {
        return $this->casePack($assignment->bookVersion, $assignment->case_id,
            fn (int $number): string => route('api.guest.image', [$assignment, $number]));
    }

    private function casePack(BookVersion $version, string $caseId, Closure $imageUrl): JsonResponse
    {
        $case = $version->catalog['cases'][$caseId] ?? null;
        abort_unless($version->status === 'published' && $version->assignable && $case, 404);
        $blocked = $this->hiddenPages($version)->all();
        $pages = $version->pages()->whereNotIn('number', $blocked)->get()->map(fn ($page): array => [
            'number' => $page->number, 'title' => $page->title, 'image' => $imageUrl($page->number),
            'image_width' => $page->width, 'image_height' => $page->height, 'frame' => $page->frame,
            'links' => array_values(array_filter($page->links, fn (array $link): bool => !in_array($link[0], $blocked, true))),
            'navigation' => collect($page->links)->reject(fn (array $link): bool => in_array($link[0], $blocked, true))
                ->map(fn (array $link): array => ['target' => $link[0], 'label' => $link[1]])->values(),
        ]);
        $quizzes = collect($version->catalog['quizzes'])
            ->filter(fn (array $quiz): bool => in_array($quiz['book_page'], $case['required_sequence'], true) || (!$quiz['required'] && $quiz['case_scope'] === 'Bersama'))
            ->map(fn (array $quiz): array => array_intersect_key($quiz, array_flip(['quiz_id', 'book_page', 'title', 'intro', 'question', 'options', 'hint', 'ar_reference', 'ar_hints'])))
            ->values();

        return response()->json(['data' => [
            'book_version' => $version->slug, 'case_id' => $caseId, 'entry_page' => $case['entry_page'],
            'required_pages' => $case['required_sequence'], 'pages' => $pages, 'quizzes' => $quizzes,
        ] + $this->caseSummary($version, $case, $caseId)]);
    }

    public function versions(): JsonResponse
    {
        $books = BookVersion::where('status', 'published')->where('assignable', true)->latest('id')
            ->get(['slug', 'title', 'updated_at']);

        return response()->json(['data' => $books]);
    }

    private function hiddenPages(BookVersion $version): \Illuminate\Support\Collection
    {
        return collect($version->catalog['routing_pages'])
            ->whereIn('page_type', ['ending', 'pembahasan'])->pluck('page_number');
    }

    private function caseSummary(BookVersion $version, array $case, string $id): array
    {
        $routes = collect($version->catalog['routing_pages'])->keyBy('page_number');
        $intro = $routes->get($case['intro_page']);
        $content = json_decode(file_get_contents(resource_path('book/case-story.json')), true, flags: JSON_THROW_ON_ERROR);
        $synopsis = $content[$case['intro_page']] ?? 'Ikuti rekaman Nara dan amati bukti sebelum menyusun simpulan.';
        $story = collect([$case['intro_page'], 4])->unique()->filter(fn (int $number): bool => $routes->has($number))
            ->map(fn (int $number): array => [
                'number' => $number, 'title' => $routes[$number]['title'],
                'text' => $content[$number] ?? $routes[$number]['title'],
                'navigation' => $routes[$number]['navigation'],
            ])->values()->all();

        return [
            'id' => $id,
            'name' => 'Kasus '.substr($id, 1),
            'title' => $case['title'] ?? $intro['title'],
            'synopsis' => $case['synopsis'] ?? $synopsis,
            'story' => $case['story'] ?? $story,
            'entry_page' => $case['entry_page'],
            'required_count' => count($case['required_sequence']),
        ];
    }
}

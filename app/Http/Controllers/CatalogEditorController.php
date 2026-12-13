<?php

namespace App\Http\Controllers;

use App\Models\BookVersion;
use App\Models\PublicCatalogCase;
use App\Services\CatalogDraft;
use App\Services\PublishCatalogCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use JsonException;

class CatalogEditorController extends Controller
{
    public function index(): View
    {
        $cases = PublicCatalogCase::with('current', 'edition')->orderBy('case_key')->get();
        $editions = BookVersion::where('status', 'practice')->where('assignable', false)->get();

        return view('editor.practice', compact('cases', 'editions'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $input = $request->validate([
            'case_key' => ['required', 'regex:/^[a-z][a-z0-9-]{0,79}$/D', 'unique:public_catalog_cases'],
            'edition' => ['required', 'alpha_dash:ascii', 'max:100'],
        ]);
        $case = DB::transaction(function () use ($input, $request): PublicCatalogCase {
            $edition = BookVersion::firstOrCreate(['slug' => $input['edition']], [
                'title' => $input['edition'], 'status' => 'practice', 'assignable' => false,
                'catalog' => ['drafts' => [], 'markers' => []],
            ]);
            $case = PublicCatalogCase::create(['case_key' => $input['case_key'], 'book_version_id' => $edition->id]);
            $this->saveDraft($request, $case);

            return $case;
        });

        return $request->expectsJson() ? response()->json(['id' => $case->case_key], 201) : to_route('practice.show', $case);
    }

    public function show(Request $request, PublicCatalogCase $case): View|JsonResponse
    {
        $draft = $case->edition->catalog['drafts'][$case->case_key] ?? null;
        abort_if(!$draft, 404);
        $draft = app(CatalogDraft::class)->validate($draft, $case->edition);

        return $request->expectsJson() ? response()->json(['draft' => $draft]) : view('editor.edit-practice', compact('case', 'draft'));
    }

    public function update(Request $request, PublicCatalogCase $case): RedirectResponse|JsonResponse
    {
        DB::transaction(fn () => $this->saveDraft($request, PublicCatalogCase::lockForUpdate()->findOrFail($case->id)));

        return $request->expectsJson() ? response()->json(['id' => $case->case_key]) : back()->with('status', 'Draf tersimpan.');
    }

    private function saveDraft(Request $request, PublicCatalogCase $case): void
    {
        $edition = $case->edition()->lockForUpdate()->firstOrFail();
        abort_unless($edition->status === 'practice' && !$edition->assignable, 409);
        $input = $request->validate(['draft' => 'required'])['draft'];
        try {
            $draft = is_string($input) ? json_decode($input, true, flags: JSON_THROW_ON_ERROR) : $input;
        } catch (JsonException $e) {
            throw ValidationException::withMessages(['draft' => $e->getMessage()]);
        }
        $catalog = $edition->catalog;
        $catalog['drafts'][$case->case_key] = app(CatalogDraft::class)->validate(is_array($draft) ? $draft : [], $edition);
        $edition->update(['catalog' => $catalog]);
    }

    public function destroy(Request $request, PublicCatalogCase $case): RedirectResponse|JsonResponse
    {
        DB::transaction(function () use ($case): void {
            $locked = PublicCatalogCase::lockForUpdate()->findOrFail($case->id);
            abort_if($locked->published_revision_id, 409, 'Tarik publikasi terlebih dahulu.');
            $edition = $locked->edition()->lockForUpdate()->firstOrFail();
            $catalog = $edition->catalog;
            abort_unless(isset($catalog['drafts'][$locked->case_key]), 404);
            unset($catalog['drafts'][$locked->case_key]);
            $edition->update(['catalog' => $catalog]);
            if (!$locked->revisions()->exists()) {
                $locked->delete();
            }
        });

        return $request->expectsJson() ? response()->json(null, 204) : to_route('practice.index');
    }

    public function publish(Request $request, PublicCatalogCase $case, PublishCatalogCase $publisher): RedirectResponse|JsonResponse
    {
        $request->validate(['public_practice' => 'accepted']);
        $revision = $publisher->publish($case);

        return $request->expectsJson() ? response()->json(['revision' => $revision->revision]) : back()->with('status', "Revisi {$revision->revision} terbit.");
    }

    public function withdraw(Request $request, PublicCatalogCase $case): RedirectResponse|JsonResponse
    {
        PublicCatalogCase::whereKey($case->id)->update(['published_revision_id' => null]);

        return $request->expectsJson() ? response()->json(null, 204) : back()->with('status', 'Publikasi ditarik.');
    }
}

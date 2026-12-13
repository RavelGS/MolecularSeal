<?php

namespace App\Http\Controllers;

use App\Models\BookVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use JsonException;
use RuntimeException;
use Throwable;

class EditorController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeEditor($request);
        $versions = BookVersion::where('status', '!=', 'practice')->withCount('pages')->latest('id')->get();
        $source = $versions->first(fn (BookVersion $version): bool => $version->assignable && $version->status === 'published');

        return view('editor.index', compact('versions', 'source'));
    }

    public function draft(Request $request, BookVersion $version): RedirectResponse
    {
        $this->authorizeEditor($request);
        abort_unless($version->status === 'published' && $version->assignable, 404);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'alpha_dash:ascii', 'max:100', 'unique:book_versions'],
        ]);
        $draft = DB::transaction(function () use ($version, $data): BookVersion {
            $catalog = $version->catalog;
            $catalog['content_version'] = $data['slug'];
            $draft = BookVersion::create($data + ['status' => 'draft', 'catalog' => $catalog]);
            foreach ($version->pages as $page) {
                $draft->pages()->create($page->only(['number', 'title', 'image_path', 'width', 'height', 'frame', 'links']));
            }

            return $draft;
        });

        return redirect()->route('editor.show', [$draft, 5])->with('status', 'Draf dibuat. Tinjau gambar dan area klik sebelum terbit.');
    }

    public function show(Request $request, BookVersion $version, int $number): View
    {
        $this->authorizeEditor($request);
        abort_if($version->status === 'practice', 404);
        $page = $version->pages()->where('number', $number)->firstOrFail();
        $numbers = $version->pages()->pluck('number');

        return view('editor.show', compact('version', 'page', 'numbers'));
    }

    public function upload(Request $request, BookVersion $version, int $number): RedirectResponse
    {
        $this->authorizeEditor($request);
        $data = $request->validate([
            'image' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:20480'],
            'same_layout' => ['nullable', 'boolean'],
            'areas' => ['nullable', 'string', 'max:20000'],
        ]);
        $image = $data['image'];
        $dimensions = getimagesize($image->getRealPath());
        abort_unless($dimensions, 422, 'Dimensi gambar tidak terbaca.');
        $stored = null;
        try {
            DB::transaction(function () use ($version, $number, $data, $image, $dimensions, &$stored): void {
                $draft = BookVersion::query()->lockForUpdate()->findOrFail($version->id);
                abort_unless($draft->status === 'draft', 409, 'Edisi terbit terkunci.');
                $page = $draft->pages()->where('number', $number)->firstOrFail();
                $links = $page->links;
                if ($data['same_layout'] ?? false) {
                    $ratio = $page->width * $page->frame[2] / ($page->height * $page->frame[3]);
                    if (abs($dimensions[0] / $dimensions[1] / $ratio - 1) > 0.02) {
                        throw ValidationException::withMessages(['image' => 'Rasio gambar berbeda. Isi koordinat area klik yang sesuai.']);
                    }
                } elseif ($links) {
                    $links = $this->applyCoordinates($links, $data['areas'] ?? '');
                }
                $stored = $image->store('books/uploads', 'local');
                if (!$stored) {
                    throw new RuntimeException('Berkas gambar gagal disimpan.');
                }
                $page->update(['image_path' => $stored, 'width' => $dimensions[0], 'height' => $dimensions[1], 'frame' => [0, 0, 1, 1], 'links' => $links]);
            });
        } catch (Throwable $error) {
            if ($stored) {
                Storage::disk('local')->delete($stored);
            }
            throw $error;
        }

        return back()->with('status', 'Gambar asli dan koordinat halaman sudah tersimpan.');
    }

    public function publish(Request $request, BookVersion $version): RedirectResponse
    {
        $this->authorizeEditor($request);
        DB::transaction(function () use ($version): void {
            $draft = BookVersion::query()->lockForUpdate()->findOrFail($version->id);
            abort_unless($draft->status === 'draft', 409);
            $pages = $draft->pages;
            $expected = collect($draft->catalog['routing_pages'])->pluck('page_number')->all();
            if ($pages->pluck('number')->all() !== $expected || $pages->contains(fn ($page): bool => !Storage::disk('local')->exists($page->image_path))) {
                throw ValidationException::withMessages(['publish' => 'Lengkapi gambar seluruh halaman sebelum menerbitkan edisi.']);
            }
            $draft->update(['status' => 'published']);
        });

        return redirect()->route('editor.index')->with('status', 'Edisi terbit dan tersedia untuk penugasan.');
    }

    private function applyCoordinates(array $links, string $json): array
    {
        try {
            $areas = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages(['areas' => 'Isi koordinat dalam format JSON yang valid.']);
        }
        if (!is_array($areas) || !array_is_list($areas) || count($areas) !== count($links)) {
            throw ValidationException::withMessages(['areas' => 'Jumlah area harus sama dengan jumlah tautan pada halaman.']);
        }
        foreach ($areas as $index => $area) {
            if (!is_array($area) || !array_is_list($area) || count($area) !== 4
                || array_filter($area, fn ($part): bool => !is_float($part) && !is_int($part))
                || min($area) < 0 || $area[2] <= 0 || $area[3] <= 0 || $area[0] + $area[2] > 1 || $area[1] + $area[3] > 1) {
                throw ValidationException::withMessages(['areas' => 'Setiap area harus berisi [x, y, lebar, tinggi] dalam rentang halaman 0–1.']);
            }
            $links[$index] = [...array_slice($links[$index], 0, 2), ...$area];
        }

        return $links;
    }

    private function authorizeEditor(Request $request): void
    {
        abort_unless($request->user()->role === 'editor', 403);
    }
}

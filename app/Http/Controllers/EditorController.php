<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\BookPage;
use App\Models\BookVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
        $versions = BookVersion::where('status', '!=', 'practice')->withCount(['pages', 'assignments'])->withMin('pages', 'number')->latest('id')->get();
        $source = $versions->first(fn (BookVersion $version): bool => $version->assignable && $version->status === 'published');

        return view('editor.index', compact('versions', 'source'));
    }

    public function storeNew(Request $request): RedirectResponse
    {
        $this->authorizeEditor($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:140'],
            'slug' => ['nullable', 'alpha_dash:ascii', 'max:64', 'unique:book_versions,slug'],
            'assignable' => ['nullable', 'boolean'],
            'publish_now' => ['nullable', 'boolean'],
            'pages' => ['nullable', 'array', 'max:120'],
            'pages.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:12288'],
        ]);

        $slug = $data['slug'] ?? '';
        if ($slug === '') {
            $base = Str::slug($data['title']) ?: 'buku';
            $base = Str::limit($base, 54, '');
            $slug = $base;
            $suffix = 2;
            while (BookVersion::where('slug', $slug)->exists()) {
                $slug = "{$base}-{$suffix}";
                $suffix++;
            }
        }

        $files = $request->file('pages', []);
        $publishNow = (bool) ($data['publish_now'] ?? false) && count($files) > 0;
        $storedPaths = [];

        try {
            $version = DB::transaction(function () use ($data, $slug, $files, $publishNow, &$storedPaths): BookVersion {
                $catalog = [
                    'content_version' => $slug,
                    'reader_entry' => 1,
                    'cases' => [],
                    'quizzes' => [],
                    'routing_pages' => [],
                ];
                $version = BookVersion::create([
                    'title' => $data['title'],
                    'slug' => $slug,
                    'status' => $publishNow ? 'published' : 'draft',
                    'assignable' => false,
                    'catalog' => $catalog,
                ]);

                $disk = Storage::disk('local');
                foreach ($files as $idx => $file) {
                    $num = $idx + 1;
                    $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
                    $path = $disk->putFileAs("books/{$slug}", $file, "{$num}.{$ext}");
                    if (!$path) {
                        throw new RuntimeException('Berkas halaman gagal disimpan.');
                    }
                    $storedPaths[] = $path;
                    $dim = getimagesize($file->getRealPath());
                    $version->pages()->create([
                        'number' => $num,
                        'title' => "Halaman {$num}",
                        'image_path' => $path,
                        'width' => $dim ? $dim[0] : 1240,
                        'height' => $dim ? $dim[1] : 1760,
                        'frame' => [0, 0, 1, 1],
                        'links' => [],
                    ]);
                }

                return $version;
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($storedPaths);
            throw $error;
        }

        if ($version->pages()->exists()) {
            return redirect()->route('editor.show', [$version, 1])->with('status', 'Buku baru berhasil dibuat.');
        }

        return redirect()->route('editor.index')->with('status', 'Buku baru berhasil dibuat. Tambahkan halaman gambar lewat menu editor.');
    }

    public function addPage(Request $request, BookVersion $version): RedirectResponse
    {
        $this->authorizeEditor($request);
        abort_if($version->status === 'practice', 404);
        $data = $request->validate([
            'number' => ['required', 'integer', 'min:0', 'max:999'],
            'title' => ['nullable', 'string', 'max:140'],
            'image' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:20480'],
        ]);

        if ($version->pages()->where('number', $data['number'])->exists()) {
            throw ValidationException::withMessages(['number' => "Halaman {$data['number']} sudah ada pada buku ini."]);
        }

        $file = $data['image'];
        $dim = getimagesize($file->getRealPath());
        abort_unless($dim, 422, 'Dimensi gambar tidak terbaca.');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $stored = Storage::disk('local')->putFileAs("books/{$version->slug}", $file, "{$data['number']}.{$ext}");
        if (!$stored) {
            throw new RuntimeException('Berkas gambar gagal disimpan.');
        }

        $version->pages()->create([
            'number' => (int) $data['number'],
            'title' => trim((string) ($data['title'] ?? '')) ?: "Halaman {$data['number']}",
            'image_path' => $stored,
            'width' => $dim[0],
            'height' => $dim[1],
            'frame' => [0, 0, 1, 1],
            'links' => [],
        ]);

        return redirect()->route('editor.show', [$version, (int) $data['number']])->with('status', "Halaman {$data['number']} ditambahkan.");
    }

    public function updateLinks(Request $request, BookVersion $version, int $number): RedirectResponse
    {
        $this->authorizeEditor($request);
        abort_if($version->status === 'practice', 404);
        $data = $request->validate([
            'links_json' => ['required', 'string', 'max:60000'],
        ]);

        try {
            $decoded = json_decode($data['links_json'], true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages(['links_json' => 'Format JSON kotak tombol tidak valid.']);
        }
        if (!is_array($decoded) || !array_is_list($decoded)) {
            throw ValidationException::withMessages(['links_json' => 'Daftar kotak tombol harus berupa array JSON.']);
        }

        $sanitized = [];
        foreach ($decoded as $item) {
            if (!is_array($item) || !array_is_list($item) || count($item) !== 6) {
                throw ValidationException::withMessages(['links_json' => 'Setiap kotak tombol harus berisi [tujuan, label, x, y, w, h].']);
            }
            $dest = filter_var($item[0], FILTER_VALIDATE_INT);
            $label = trim((string) $item[1]);
            $coords = array_slice($item, 2, 4);
            if ($dest === false || $dest < 0 || $dest > 999 || $label === '') {
                throw ValidationException::withMessages(['links_json' => 'Tujuan halaman dan label wajib diisi pada setiap kotak tombol.']);
            }
            if (array_filter($coords, fn ($v): bool => !is_float($v) && !is_int($v))) {
                throw ValidationException::withMessages(['links_json' => 'Koordinat x, y, w, h harus berupa angka.']);
            }
            $x = max(0.0, min(0.99, (float) $coords[0]));
            $y = max(0.0, min(0.99, (float) $coords[1]));
            $w = max(0.01, min(1.0 - $x, (float) $coords[2]));
            $h = max(0.01, min(1.0 - $y, (float) $coords[3]));
            $sanitized[] = [(int) $dest, Str::limit($label, 140, ''), round($x, 4), round($y, 4), round($w, 4), round($h, 4)];
        }

        $page = $version->pages()->where('number', $number)->firstOrFail();
        $page->update(['links' => $sanitized]);

        // Sinkronkan ke pages.json lokal jika ini edisi MS60 agar seeder tetap selaras
        if ($version->slug === BookVersion::MS60_EBOOK) {
            $disk = Storage::disk('local');
            $manifestPath = 'books/ms60-ebook/pages.json';
            if ($disk->exists($manifestPath)) {
                $manifest = json_decode((string) $disk->get($manifestPath), true);
                if (is_array($manifest)) {
                    foreach ($manifest as $idx => $entry) {
                        if (($entry['number'] ?? null) === $number) {
                            $manifest[$idx]['links'] = $sanitized;
                            break;
                        }
                    }
                    $disk->put($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                }
            }
        }

        return back()->with('status', 'Kotak tombol halaman berhasil diperbarui.');
    }

    public function toggleHidden(Request $request, BookVersion $version): RedirectResponse
    {
        $this->authorizeEditor($request);
        abort_if($version->status === 'practice', 404);
        if ($version->status === 'draft') {
            return back()->withErrors(['version' => 'Buku berstatus draf tidak perlu disembunyikan - terbitkan atau hapus saja.']);
        }
        $nextStatus = $version->status === 'hidden' ? 'published' : 'hidden';
        $version->update(['status' => $nextStatus]);

        return back()->with('status', $nextStatus === 'hidden'
            ? "Buku {$version->title} disembunyikan dari E-book & penugasan baru."
            : "Buku {$version->title} ditampilkan kembali.");
    }

    public function destroy(Request $request, BookVersion $version): RedirectResponse
    {
        $this->authorizeEditor($request);
        abort_if($version->status === 'practice', 404);
        if (Assignment::where('book_version_id', $version->id)->exists()) {
            return back()->withErrors(['version' => 'Buku ini masih dipakai oleh tugas kelas. Gunakan tombol Sembunyikan agar riwayat nilai tidak hilang.']);
        }

        $imagePaths = $version->pages()->pluck('image_path')->all();
        DB::transaction(function () use ($version): void {
            $version->pages()->delete();
            $version->delete();
        });

        $disk = Storage::disk('local');
        foreach ($imagePaths as $path) {
            if ($path && !BookPage::where('image_path', $path)->exists()) {
                $disk->delete($path);
            }
        }

        return redirect()->route('editor.index')->with('status', "Buku {$version->title} berhasil dihapus.");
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
            $expected = collect($draft->catalog['routing_pages'] ?? [])->pluck('page_number')->all();
            $missingExpected = $expected !== [] && $pages->pluck('number')->all() !== $expected;
            if ($pages->isEmpty() || $missingExpected || $pages->contains(fn ($page): bool => !Storage::disk('local')->exists($page->image_path))) {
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

<?php

namespace App\Http\Controllers;

use App\Services\AppReleaseStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AppReleaseController extends Controller
{
    public function __construct(private readonly AppReleaseStore $store) {}

    public function show(): View
    {
        $active = $this->store->active();
        $releases = $this->store->all();

        return view('app.download', [
            'active' => $active,
            'releases' => $releases,
            'landingUrl' => route('app.show'),
            'directUrl' => route('app.download'),
        ]);
    }

    public function download(): Response
    {
        $active = $this->store->active();
        if (!$active) {
            return redirect()->route('app.show')->with('status', 'Berkas aplikasi belum tersedia untuk diunduh.');
        }

        if (($active['source'] ?? null) === 'external' && !empty($active['external_url'])) {
            $this->store->recordDownload($active['id']);

            return redirect()->away($active['external_url'], 302)
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
        }

        $path = $active['file_path'] ?? null;
        if (!$path || !Storage::disk('local')->exists($path)) {
            return redirect()->route('app.show')->withErrors([
                'download' => 'Berkas APK pada versi aktif tidak ditemukan di server. Hubungi tim konten.',
            ]);
        }

        $this->store->recordDownload($active['id']);
        $filename = $active['download_filename'] ?? 'MolecularSeal.apk';

        return Storage::disk('local')->download($path, $filename, [
            'Content-Type' => 'application/vnd.android.package-archive',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function index(Request $request): View
    {
        $this->authorizeEditor($request);

        return view('editor.app', [
            'active' => $this->store->active(),
            'activeId' => $this->store->activeId(),
            'releases' => $this->store->all(),
            'landingUrl' => route('app.show'),
            'directUrl' => route('app.download'),
            'maxUploadLabel' => ini_get('upload_max_filesize') ?: '2M',
            'maxPostLabel' => ini_get('post_max_size') ?: '8M',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeEditor($request);

        $data = $request->validate([
            'version' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._+-]+$/'],
            'source' => ['required', 'in:upload,external'],
            'apk_file' => ['required_if:source,upload', 'nullable', 'file', 'max:307200'],
            'external_url' => ['required_if:source,external', 'nullable', 'url:http,https', 'max:1000'],
            'size_label' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'activate' => ['nullable', 'boolean'],
        ], [
            'version.regex' => 'Nomor versi hanya boleh berisi huruf, angka, titik, garis hubung, garis bawah, atau tanda plus (contoh: v1.0.2).',
            'apk_file.required_if' => 'Pilih berkas .apk yang akan diunggah.',
            'external_url.required_if' => 'Masukkan tautan unduhan eksternal (https://...).',
        ]);

        $activate = (bool) ($data['activate'] ?? true);
        $uploader = $request->user()->name;

        if ($data['source'] === 'upload') {
            $file = $request->file('apk_file');
            $ext = strtolower((string) $file->getClientOriginalExtension());
            if ($ext !== 'apk') {
                throw ValidationException::withMessages([
                    'apk_file' => 'Berkas harus berekstensi .apk (paket aplikasi Android).',
                ]);
            }
            $release = $this->store->addUpload($data['version'], $file, $data['notes'] ?? '', $uploader, $activate);
        } else {
            $release = $this->store->addExternal(
                $data['version'],
                $data['external_url'],
                $data['notes'] ?? '',
                $data['size_label'] ?? '',
                $uploader,
                $activate
            );
        }

        $msg = $activate
            ? "Rilis {$release['version']} tersimpan dan langsung aktif pada tautan & QR permanen."
            : "Rilis {$release['version']} tersimpan sebagai arsip (belum diaktifkan).";

        return redirect()->route('editor.app.index')->with('status', $msg);
    }

    public function activate(Request $request, string $id): RedirectResponse
    {
        $this->authorizeEditor($request);
        abort_unless($this->store->activate($id), 404);

        return redirect()->route('editor.app.index')->with('status', 'Versi aktif diperbarui. QR & tombol unduh sekarang mengarah ke versi tersebut.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $this->authorizeEditor($request);
        abort_unless($this->store->delete($id), 404);

        return redirect()->route('editor.app.index')->with('status', 'Rilis aplikasi dihapus dari daftar.');
    }

    private function authorizeEditor(Request $request): void
    {
        abort_unless($request->user()->role === 'editor', 403);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AppReleaseStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AppReleaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_can_upload_apk_switch_active_version_and_serve_same_download_url(): void
    {
        Storage::fake('local');

        $editor = User::factory()->create(['role' => 'editor']);
        $student = User::factory()->create(['role' => 'student']);

        // Non-editor cannot access editor app management
        $this->actingAs($student)->get('/konten/aplikasi')->assertForbidden();

        // Public /app works even before any release exists
        $this->get('/app')->assertOk()->assertSee('Pindai dari Ponsel');

        // Editor uploads v1.0.0 APK
        $apk1 = UploadedFile::fake()->create('MolecularSeal-1.0.0.apk', 64, 'application/zip');
        $this->actingAs($editor)->post('/konten/aplikasi', [
            'version' => 'v1.0.0',
            'source' => 'upload',
            'apk_file' => $apk1,
            'notes' => 'Rilis awal Android',
            'activate' => '1',
        ])->assertRedirect('/konten/aplikasi');

        // Permanent download URL serves v1.0.0 with APK content-type and no-store
        $dl1 = $this->get('/app/download');
        $dl1->assertOk();
        $this->assertStringContainsString('application/vnd.android.package-archive', (string) $dl1->headers->get('content-type'));
        $this->assertStringContainsString('MolecularSeal-v1.0.0.apk', (string) $dl1->headers->get('content-disposition'));
        $this->assertStringContainsString('no-store', (string) $dl1->headers->get('cache-control'));

        // Editor publishes v1.1.0 via external URL (same QR & /app/download automatically redirects to v1.1.0)
        $this->actingAs($editor)->post('/konten/aplikasi', [
            'version' => 'v1.1.0',
            'source' => 'external',
            'external_url' => 'https://example.com/releases/MolecularSeal-1.1.0.apk',
            'size_label' => '92 MB',
            'notes' => 'Perbaikan marker AN07',
            'activate' => '1',
        ])->assertRedirect('/konten/aplikasi');

        $dl2 = $this->get('/app/download');
        $dl2->assertStatus(302)->assertRedirect('https://example.com/releases/MolecularSeal-1.1.0.apk');
        $this->assertStringContainsString('no-store', (string) $dl2->headers->get('cache-control'));

        // Rollback to v1.0.0 — same /app/download URL serves v1.0.0 again
        $releases = app(AppReleaseStore::class)->all();
        $v1 = collect($releases)->firstWhere('version', 'v1.0.0');
        $this->actingAs($editor)->post("/konten/aplikasi/{$v1['id']}/aktifkan")->assertRedirect('/konten/aplikasi');

        $dl3 = $this->get('/app/download');
        $dl3->assertOk();
        $this->assertStringContainsString('MolecularSeal-v1.0.0.apk', (string) $dl3->headers->get('content-disposition'));
    }

    public function test_non_apk_upload_is_rejected(): void
    {
        Storage::fake('local');
        $editor = User::factory()->create(['role' => 'editor']);
        $badFile = UploadedFile::fake()->create('malware.exe', 12, 'application/octet-stream');

        $this->actingAs($editor)->post('/konten/aplikasi', [
            'version' => 'v1.0.0',
            'source' => 'upload',
            'apk_file' => $badFile,
            'activate' => '1',
        ])->assertSessionHasErrors('apk_file');
    }
}

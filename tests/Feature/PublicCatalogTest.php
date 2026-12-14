<?php

namespace Tests\Feature;

use App\Models\BookVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_published_change_preserves_older_content_and_images(): void
    {
        $disk = Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $quiz = [
            'id' => 'Q01', 'title' => 'Uji', 'intro' => '', 'question' => 'Pilih?', 'hint' => 'Lihat',
            'correct_option_id' => 'a', 'options' => [
                ['id' => 'a', 'label' => 'A', 'text' => 'Satu', 'next_page_id' => 'end'],
                ['id' => 'b', 'label' => 'B', 'text' => 'Dua', 'next_page_id' => 'start'],
            ],
        ];
        $base = ['ar_reference' => null, 'marker_page' => null, 'body' => '', 'links' => []];
        $draft = ['title' => 'Kasus', 'synopsis' => 'Contoh', 'entry_page_id' => 'start', 'pages' => [
            $base + ['id' => 'start', 'number' => 1, 'label' => 'P1', 'kind' => 'quiz', 'title' => 'Awal', 'quizzes' => [$quiz]],
            $base + ['id' => 'end', 'number' => 2, 'label' => 'P2', 'kind' => 'ending', 'title' => 'Akhir', 'quizzes' => []],
        ]];
        $this->postJson('/latihan', ['case_key' => 'sample', 'edition' => 'preview', 'draft' => $draft])->assertCreated();
        $edition = BookVersion::where('slug', 'preview')->firstOrFail();
        $this->assertFalse($edition->assignable);
        $this->getJson('/api/book-versions/preview/cases/sample')->assertNotFound();
        $image = file_get_contents(resource_path('book/images/marker-5.jpg'));
        $disk->put('one.jpg', $image);
        $edition->pages()->create(['number' => 1, 'title' => 'P1', 'image_path' => 'one.jpg',
            'width' => 1, 'height' => 1, 'links' => [], 'frame' => [0, 0, 1, 1]]);
        $url = '/api/catalog/v1/cases/sample/revisions/1';
        $this->getJson($url)->assertNotFound();
        $publish = '/latihan/sample/terbit';
        $consent = ['public_practice' => true];
        $this->postJson($publish, $consent)->assertOk()->assertJsonPath('revision', 1);
        $original = $this->getJson($url)->assertOk()->assertJsonPath('data.pages.0.body', '')->json();
        $revision = 1;
        foreach (['title', 'pages.0.quizzes.0.question', 'pages.0.quizzes.0.options.0.text',
            'pages.0.quizzes.0.hint', 'pages.1.label', 'pages.1.body', 'pages.0.quizzes.0.correct_option_id',
            'pages.0.quizzes.0.options.1.next_page_id'] as $field) {
            $value = match ($field) {
                'pages.0.quizzes.0.correct_option_id' => 'b',
                'pages.0.quizzes.0.options.1.next_page_id' => 'end',
                default => 'Baru',
            };
            data_set($draft, $field, $value);
            $this->putJson('/latihan/sample', compact('draft'))->assertOk();
            $this->postJson($publish, $consent)->assertOk()->assertJsonPath('revision', ++$revision);
            $this->getJson("/api/catalog/v1/cases/sample/revisions/{$revision}")->assertJsonPath('data.'.$field, $value);
        }
        $disk->put('one.jpg', file_get_contents(resource_path('book/images/marker-11.jpg')));
        $this->postJson($publish, $consent)->assertOk()->assertJsonPath('revision', ++$revision);
        $this->postJson($publish, $consent)->assertOk()->assertJsonPath('revision', $revision);
        $this->getJson($url)->assertExactJson($original);
        $this->get($url.'/pages/start/image')->assertOk()->assertHeader('ETag', '"'.hash('sha256', $image).'"');
        $this->postJson('/latihan/sample/tarik')->assertNoContent();
        $this->getJson($url)->assertNotFound();
        $this->get($url.'/pages/start/image')->assertNotFound();
    }

    public function test_catalog_manifest_supports_local_image_key_and_dual_ar_placements(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $quiz = [
            'id' => 'Q08', 'title' => 'Jaring Stabil', 'intro' => '', 'question' => 'Pilih?', 'hint' => 'Lihat',
            'correct_option_id' => 'a', 'options' => [
                ['id' => 'a', 'label' => 'A', 'text' => 'Benar', 'next_page_id' => 'p37'],
                ['id' => 'b', 'label' => 'B', 'text' => 'Salah', 'next_page_id' => 'p37'],
            ],
        ];
        $draft = [
            'title' => 'Kasus Manifest AR', 'synopsis' => 'Uji manifest lokal', 'entry_page_id' => 'p25',
            'pages' => [
                [
                    'id' => 'p25', 'number' => 25, 'label' => 'HALAMAN 25', 'kind' => 'quiz', 'title' => 'Jaring',
                    'body' => 'Amati jaring netral.', 'ar_reference' => null, 'marker_page' => null,
                    'image_key' => 'p25',
                    'ar' => ['placement_id' => 'ar_p25_netral', 'asset_id' => 'AN07', 'mode' => 'neutral', 'vuforia_db' => null, 'vuforia_target' => null],
                    'links' => [], 'quizzes' => [$quiz],
                ],
                [
                    'id' => 'p37', 'number' => 37, 'label' => 'HALAMAN 37', 'kind' => 'ending', 'title' => 'Fibrin',
                    'body' => 'Ikatan silang XIIIa.', 'ar_reference' => null, 'marker_page' => null,
                    'image_key' => 'p37',
                    'ar' => ['placement_id' => 'ar_p37_pembentukan', 'asset_id' => 'AN07', 'mode' => 'material', 'vuforia_db' => null, 'vuforia_target' => null],
                    'links' => [], 'quizzes' => [],
                ],
            ],
        ];
        $this->postJson('/latihan', ['case_key' => 'manifest-ar', 'edition' => 'ms60-local', 'draft' => $draft])->assertCreated();
        $this->postJson('/latihan/manifest-ar/terbit', ['public_practice' => true])->assertOk()->assertJsonPath('revision', 1);
        $this->getJson('/api/catalog/v1/cases/manifest-ar/revisions/1')
            ->assertOk()
            ->assertJsonPath('data.pages.0.image_key', 'p25')
            ->assertJsonPath('data.pages.0.ar.placement_id', 'ar_p25_netral')
            ->assertJsonPath('data.pages.0.ar.mode', 'neutral')
            ->assertJsonPath('data.pages.1.ar.placement_id', 'ar_p37_pembentukan')
            ->assertJsonPath('data.pages.1.ar.asset_id', 'AN07');
    }
}

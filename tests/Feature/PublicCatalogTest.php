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
}

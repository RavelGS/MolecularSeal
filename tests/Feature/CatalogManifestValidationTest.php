<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CatalogManifestValidationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Draf berbentuk manifest 58 halaman: image_key "pXX" di tiap halaman, objek ar hanya di halaman penempatan.
     * Halaman p40 sengaja memakai "ar" => null untuk memastikan bentuk itu tetap diterima dan tersimpan.
     */
    private function draft(): array
    {
        $quiz = [
            'id' => 'Q08', 'title' => 'Jaring Stabil', 'intro' => 'Amati jaring.', 'question' => 'Jaring mana yang stabil?',
            'hint' => 'Lihat ikatan silang.', 'correct_option_id' => 'a', 'options' => [
                ['id' => 'a', 'label' => 'A', 'text' => 'Jaring dengan ikatan silang', 'next_page_id' => 'p37'],
                ['id' => 'b', 'label' => 'B', 'text' => 'Jaring tanpa ikatan', 'next_page_id' => 'p37'],
            ],
        ];
        $common = ['body' => '', 'ar_reference' => null, 'marker_page' => null];

        return [
            'title' => 'Kasus Manifest AR', 'synopsis' => 'Uji manifest lokal 58 halaman.', 'entry_page_id' => 'p25',
            'pages' => [
                ['id' => 'p25', 'number' => 25, 'title' => 'Jaring yang Semakin Stabil', 'label' => 'HALAMAN 25',
                    'kind' => 'quiz', 'image_key' => 'p25', 'links' => [], 'quizzes' => [$quiz], 'body' => 'Amati jaring netral.',
                    'ar' => ['placement_id' => 'ar_p25_netral', 'asset_id' => 'AN07', 'mode' => 'neutral',
                        'vuforia_db' => null, 'vuforia_target' => null]] + $common,
                ['id' => 'p37', 'number' => 37, 'title' => 'Dari Trombin ke Jaring Fibrin', 'label' => 'HALAMAN 37',
                    'kind' => 'story', 'image_key' => 'p37', 'quizzes' => [],
                    'ar' => ['placement_id' => 'ar_p37_pembentukan', 'asset_id' => 'AN07', 'mode' => 'material',
                        'vuforia_db' => null, 'vuforia_target' => null],
                    'links' => [['label' => 'Lanjut ke glosarium', 'target_page_id' => 'p39']]] + $common,
                ['id' => 'p39', 'number' => 39, 'title' => 'Glosarium Faktor dan Istilah', 'label' => 'HALAMAN 39',
                    'kind' => 'story', 'image_key' => 'p39', 'quizzes' => [],
                    'ar' => ['placement_id' => 'ar_p39_an08', 'asset_id' => 'AN08', 'mode' => 'material',
                        'vuforia_db' => null, 'vuforia_target' => null],
                    'links' => [['label' => 'Lanjut ke penutup', 'target_page_id' => 'p40']]] + $common,
                ['id' => 'p40', 'number' => 40, 'title' => 'Berkas siap diperiksa?', 'label' => 'HALAMAN 40',
                    'kind' => 'ending', 'image_key' => 'p40', 'ar' => null, 'links' => [], 'quizzes' => []] + $common,
            ],
        ];
    }

    private function createDraft(array $draft): void
    {
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $this->postJson('/latihan', ['case_key' => 'manifest-ar', 'edition' => 'ms60-local', 'draft' => $draft])
            ->assertCreated();
    }

    public function test_manifest_draft_with_image_key_and_ar_is_stored_and_published_intact(): void
    {
        $this->createDraft($this->draft());

        $stored = $this->getJson('/latihan/manifest-ar')->assertOk()->json('draft');
        $this->assertSame(['p25', 'p37', 'p39', 'p40'], array_column($stored['pages'], 'image_key'));
        $this->assertSame('ar_p25_netral', $stored['pages'][0]['ar']['placement_id']);
        $this->assertNull($stored['pages'][0]['ar']['vuforia_db']);
        $this->assertNull($stored['pages'][3]['ar']);

        $this->postJson('/latihan/manifest-ar/terbit', ['public_practice' => true])
            ->assertOk()->assertJsonPath('revision', 1);
        $package = $this->getJson('/api/catalog/v1/cases/manifest-ar/revisions/1')->assertOk()->json('data');
        foreach ($package['pages'] as $page) {
            $this->assertSame(sprintf('p%02d', $page['number']), $page['image_key']);
        }
        $this->assertSame('neutral', $package['pages'][0]['ar']['mode']);
        $this->assertSame('AN07', $package['pages'][0]['ar']['asset_id']);
        $this->assertNull($package['pages'][0]['ar']['vuforia_target']);
        $this->assertSame('ar_p37_pembentukan', $package['pages'][1]['ar']['placement_id']);
        $this->assertSame('ar_p39_an08', $package['pages'][2]['ar']['placement_id']);
        $this->assertSame('material', $package['pages'][2]['ar']['mode']);
        $this->assertNull($package['pages'][3]['ar']);
    }

    public static function invalidArProvider(): array
    {
        return [
            'placement_id ganda' => ['pages.1.ar.placement_id', 'ar_p25_netral', 'pages.1.ar.placement_id'],
            'mode tidak dikenal' => ['pages.0.ar.mode', 'ulasan', 'pages.0.ar.mode'],
            'mode kosong' => ['pages.0.ar.mode', null, 'pages.0.ar.mode'],
            'asset_id hilang' => ['pages.0.ar.asset_id', null, 'pages.0.ar.asset_id'],
            'placement_id berspasi' => ['pages.2.ar.placement_id', 'ar p39', 'pages.2.ar.placement_id'],
            'image_key bukan pola pXX' => ['pages.0.image_key', 'p25.png', 'pages.0.image_key'],
            'image_key berisi garis miring' => ['pages.2.image_key', '../p39', 'pages.2.image_key'],
        ];
    }

    #[DataProvider('invalidArProvider')]
    public function test_invalid_manifest_fields_are_rejected_with_422(string $field, mixed $value, string $errorKey): void
    {
        $draft = $this->draft();
        data_set($draft, $field, $value);

        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $this->postJson('/latihan', ['case_key' => 'manifest-ar', 'edition' => 'ms60-local', 'draft' => $draft])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$errorKey]);
        $this->assertDatabaseCount('public_catalog_cases', 0);
    }

    public function test_invalid_update_keeps_the_previous_valid_manifest(): void
    {
        $valid = $this->draft();
        $this->createDraft($valid);

        $broken = $valid;
        $broken['pages'][0]['ar'] = $broken['pages'][1]['ar'];
        $broken['pages'][2]['image_key'] = 'p39.jpg';
        $this->putJson('/latihan/manifest-ar', ['draft' => $broken])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pages.0.ar.placement_id', 'pages.2.image_key']);

        $stored = $this->getJson('/latihan/manifest-ar')->assertOk()->json('draft');
        $this->assertSame('ar_p25_netral', $stored['pages'][0]['ar']['placement_id']);
        $this->assertSame(['p25', 'p37', 'p39', 'p40'], array_column($stored['pages'], 'image_key'));
    }

    private function draftWithHints(): array
    {
        $draft = $this->draft();
        $draft['pages'][0]['ar']['hints'] = [
            ['id' => 'tepi_endotel', 'title' => 'Tepi Endotel Cedera',
                'body' => 'Celah endotel menyingkap kolagen subendotel di lokasi luka.',
                'anchor_x' => 0, 'anchor_y' => 0.23, 'anchor_z' => 0],
            ['id' => 'dinding_pembuluh', 'title' => 'Dinding Pembuluh',
                'body' => 'Otot polos dinding pembuluh menyempit pada cedera lokal.',
                'anchor_x' => 0.1, 'anchor_y' => 0.05, 'anchor_z' => -0.08],
        ];

        return $draft;
    }

    public function test_manifest_ar_without_hints_stays_valid_and_payload_is_unchanged(): void
    {
        $this->createDraft($this->draft());

        $stored = $this->getJson('/latihan/manifest-ar')->assertOk()->json('draft');
        $this->assertSame('ar_p25_netral', $stored['pages'][0]['ar']['placement_id']);
        $this->assertEmpty($stored['pages'][0]['ar']['hints'] ?? null);

        $this->postJson('/latihan/manifest-ar/terbit', ['public_practice' => true])
            ->assertOk()->assertJsonPath('revision', 1);
        $package = $this->getJson('/api/catalog/v1/cases/manifest-ar/revisions/1')->assertOk()->json('data');
        $this->assertSame('ar_p25_netral', $package['pages'][0]['ar']['placement_id']);
        $this->assertArrayNotHasKey('hints', $package['pages'][0]['ar']);
    }

    public function test_manifest_ar_hints_are_stored_and_published_intact(): void
    {
        $this->createDraft($this->draftWithHints());

        $stored = $this->getJson('/latihan/manifest-ar')->assertOk()->json('draft');
        $this->assertSame(
            ['tepi_endotel', 'dinding_pembuluh'],
            array_column($stored['pages'][0]['ar']['hints'], 'id')
        );
        $this->assertEqualsWithDelta(0.23, $stored['pages'][0]['ar']['hints'][0]['anchor_y'], 0.0001);

        $this->postJson('/latihan/manifest-ar/terbit', ['public_practice' => true])
            ->assertOk()->assertJsonPath('revision', 1);
        $package = $this->getJson('/api/catalog/v1/cases/manifest-ar/revisions/1')->assertOk()->json('data');
        $hints = $package['pages'][0]['ar']['hints'];
        $this->assertSame(['tepi_endotel', 'dinding_pembuluh'], array_column($hints, 'id'));
        $this->assertSame('Tepi Endotel Cedera', $hints[0]['title']);
        $this->assertSame('AN07', $package['pages'][0]['ar']['asset_id']);
        $this->assertEqualsWithDelta(0.23, $hints[0]['anchor_y'], 0.0001);
        $this->assertEqualsWithDelta(-0.08, $hints[1]['anchor_z'], 0.0001);
    }

    public static function invalidHintsProvider(): array
    {
        return [
            'body kosong' => ['pages.0.ar.hints.0.body', '', 'pages.0.ar.hints.0.body'],
            'anchor_x di luar rentang' => ['pages.0.ar.hints.0.anchor_x', 12.5, 'pages.0.ar.hints.0.anchor_x'],
            'id ganda dalam satu halaman' => ['pages.0.ar.hints.1.id', 'tepi_endotel', 'draft'],
            'id mengandung spasi' => ['pages.0.ar.hints.0.id', 'tepi endotel', 'pages.0.ar.hints.0.id'],
            'key asing pada hint' => ['pages.0.ar.hints.0.icon', 'x', 'pages.0.ar.hints.0'],
        ];
    }

    #[DataProvider('invalidHintsProvider')]
    public function test_invalid_ar_hints_are_rejected_with_422(string $field, mixed $value, string $errorKey): void
    {
        $draft = $this->draftWithHints();
        data_set($draft, $field, $value);

        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $this->postJson('/latihan', ['case_key' => 'manifest-ar', 'edition' => 'ms60-local', 'draft' => $draft])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$errorKey]);
        $this->assertDatabaseCount('public_catalog_cases', 0);
    }

    public function test_same_hint_id_is_allowed_across_different_pages(): void
    {
        $draft = $this->draftWithHints();
        $draft['pages'][1]['ar']['hints'] = [
            ['id' => 'tepi_endotel', 'title' => 'Tepi Endotel Hlm. 37',
                'body' => 'ID hint yang sama pada halaman berbeda tetap diizinkan.',
                'anchor_x' => 0, 'anchor_y' => 0.1, 'anchor_z' => 0],
        ];
        $this->createDraft($draft);

        $stored = $this->getJson('/latihan/manifest-ar')->assertOk()->json('draft');
        $this->assertSame('tepi_endotel', $stored['pages'][0]['ar']['hints'][0]['id']);
        $this->assertSame('tepi_endotel', $stored['pages'][1]['ar']['hints'][0]['id']);
    }

    public function test_ar_object_without_placement_is_rejected_with_422(): void
    {
        $draft = $this->draft();
        $draft['pages'][3]['ar'] = ['mode' => 'material'];
        $draft['pages'][3]['kind'] = 'ending';

        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $this->postJson('/latihan', ['case_key' => 'manifest-ar', 'edition' => 'ms60-local', 'draft' => $draft])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pages.3.ar.placement_id', 'pages.3.ar.asset_id']);
        $this->assertDatabaseCount('public_catalog_cases', 0);
    }
}

<?php

namespace Tests\Feature;

use App\Models\BookVersion;
use App\Models\Classroom;
use App\Models\ClassroomGuest;
use App\Models\User;
use App\Services\Assessment;
use Database\Seeders\BookSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EditorAndClassroomOverhaulTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_can_update_page_hotspot_boxes_on_published_book(): void
    {
        $this->seed(BookSeeder::class);
        $editor = User::factory()->create(['role' => 'editor']);
        $book = BookVersion::where('status', 'published')->firstOrFail();

        $links = [
            [40, 'Kotak baru', 0.1, 0.2, 0.35, 0.04],
        ];

        $this->actingAs($editor)
            ->put(route('editor.links', [$book, 5]), [
                'links_json' => json_encode($links),
            ])
            ->assertRedirect();

        $page = $book->pages()->where('number', 5)->firstOrFail();
        $this->assertSame([[40, 'Kotak baru', 0.1, 0.2, 0.35, 0.04]], $page->links);
    }

    public function test_editor_can_create_hide_and_delete_book_with_assignment_guard(): void
    {
        Storage::fake('local');
        $this->seed(BookSeeder::class);
        $editor = User::factory()->create(['role' => 'editor']);
        $teacher = User::factory()->create(['role' => 'teacher']);

        // Create a real minimal 1x1 PNG without depending on PHP GD extension
        $png = UploadedFile::fake()->createWithContent(
            'hal1.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=')
        );

        $this->actingAs($editor)
            ->post(route('editor.store'), [
                'title' => 'Buku Hemostasis Ekstra',
                'slug' => 'hemostasis-ekstra',
                'publish_now' => '1',
                'pages' => [$png],
            ])
            ->assertRedirect();

        $created = BookVersion::where('slug', 'hemostasis-ekstra')->firstOrFail();
        $this->assertSame('published', $created->status);
        $this->assertSame(1, $created->pages()->count());

        // Hide the book: public ebook listing returns 404 for hidden book
        $this->actingAs($editor)
            ->post(route('editor.visibility', $created))
            ->assertRedirect();
        $this->assertSame('hidden', $created->fresh()->status);
        $this->get(route('book.show', [$created, 1]))->assertNotFound();

        // Unhide
        $this->actingAs($editor)
            ->post(route('editor.visibility', $created))
            ->assertRedirect();
        $this->assertSame('published', $created->fresh()->status);

        // Guard delete when referenced by an assignment
        $classroom = Classroom::create(['teacher_id' => $teacher->id, 'name' => 'Kelas Test', 'code' => 'MS-GUARD1']);
        $assignment = $classroom->assignments()->create([
            'name' => 'Tugas Terikat', 'case_id' => 'K1', 'book_version_id' => $created->id,
        ]);
        $this->actingAs($editor)
            ->delete(route('editor.destroy', $created))
            ->assertRedirect()
            ->assertSessionHasErrors('version');
        $this->assertDatabaseHas('book_versions', ['id' => $created->id]);

        // Once assignment is removed, editor can delete the book cleanly
        $assignment->delete();
        $this->actingAs($editor)
            ->delete(route('editor.destroy', $created))
            ->assertRedirect(route('editor.index'));
        $this->assertDatabaseMissing('book_versions', ['id' => $created->id]);
    }

    public function test_teacher_can_kick_student_and_guest_and_guest_leave_cleans_up(): void
    {
        $this->seed(BookSeeder::class);
        $book = BookVersion::where('assignable', true)->firstOrFail();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $classroom = Classroom::create(['teacher_id' => $teacher->id, 'name' => 'XII IPA 1', 'code' => 'MS-KICK01']);
        $classroom->students()->attach($student->id);
        $classroom->assignments()->create([
            'name' => 'Tugas Kelas', 'case_id' => 'K1', 'book_version_id' => $book->id,
        ]);

        // Guest #1 joins and leaves via API -> immediately deleted from guests
        $join1 = $this->postJson('/api/guest/join', ['name' => 'Ravel Tamu', 'code' => 'MS-KICK01'])
            ->assertCreated()->json('data');
        $this->assertDatabaseHas('classroom_guests', ['id' => $join1['guest_id']]);

        $this->withToken($join1['token'])->deleteJson('/api/guest/leave')->assertOk();
        $this->assertDatabaseMissing('classroom_guests', ['id' => $join1['guest_id']]);

        // Guest #2 joins -> teacher kicks guest #2
        $join2 = $this->postJson('/api/guest/join', ['name' => 'Tamu Bandel', 'code' => 'MS-KICK01'])
            ->assertCreated()->json('data');
        $guest2 = ClassroomGuest::findOrFail($join2['guest_id']);

        $this->actingAs($teacher)
            ->delete(route('classes.guests.destroy', [$classroom, $guest2]))
            ->assertRedirect();
        $this->assertDatabaseMissing('classroom_guests', ['id' => $guest2->id]);

        // Teacher kicks registered student
        $this->actingAs($teacher)
            ->delete(route('classes.students.destroy', [$classroom, $student]))
            ->assertRedirect();
        $this->assertDatabaseMissing('class_memberships', ['class_id' => $classroom->id, 'user_id' => $student->id]);
    }

    public function test_mobile_start_ping_and_clock_skew_tolerant_sync_update_teacher_results(): void
    {
        $this->seed(BookSeeder::class);
        $book = BookVersion::where('assignable', true)->firstOrFail();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $classroom = Classroom::create(['teacher_id' => $teacher->id, 'name' => 'XI Sync', 'code' => 'MS-SYNC01']);
        $assignment = $classroom->assignments()->create([
            'name' => 'Tugas Mobile', 'case_id' => 'K1', 'book_version_id' => $book->id,
        ]);

        $guestData = $this->postJson('/api/guest/join', ['name' => 'Ravel Mobile', 'code' => 'MS-SYNC01'])
            ->assertCreated()->json('data');
        $sessionId = (string) Str::uuid();

        // Simulate phone clock 2 minutes behind server when calling /start
        $skewedStart = now()->subMinutes(2);
        $this->withToken($guestData['token'])
            ->postJson("/api/guest/assignments/{$assignment->id}/start", [
                'session_id' => $sessionId,
                'started_at' => $skewedStart->toIso8601String(),
            ])
            ->assertCreated();

        // Teacher results should now show status = 'progress' (Sedang mengerjakan)
        Sanctum::actingAs($teacher);
        $this->getJson("/api/assignments/{$assignment->id}/results")
            ->assertOk()
            ->assertJsonPath('data.students.0.name', 'Ravel Mobile')
            ->assertJsonPath('data.students.0.status', 'progress');
        app('auth')->forgetGuards();

        // Now sync completed answers with device clock timestamps
        $answers = app(Assessment::class)->required($assignment)->map(fn (array $quiz): array => [
            'quiz_id' => $quiz['quiz_id'],
            'choice' => $quiz['correct_answer'],
            'answered_at' => $skewedStart->copy()->addSeconds(30)->toIso8601String(),
        ])->values()->all();

        $this->withToken($guestData['token'])
            ->postJson("/api/guest/assignments/{$assignment->id}/sync", [
                'sessionId' => $sessionId,
                'book_version' => $book->slug,
                'case_id' => 'K1',
                'started_at' => $skewedStart->toIso8601String(),
                'finished_at' => $skewedStart->copy()->addMinutes(1)->toIso8601String(),
                'answers' => $answers,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'finished')
            ->assertJsonPath('data.score', 100);

        Sanctum::actingAs($teacher);
        $this->getJson("/api/assignments/{$assignment->id}/results")
            ->assertOk()
            ->assertJsonPath('data.students.0.status', 'finished')
            ->assertJsonPath('data.students.0.score', 100);
    }

    public function test_teacher_can_update_and_delete_assignment_with_case_lock_after_attempts(): void
    {
        $this->seed(BookSeeder::class);
        $book = BookVersion::where('assignable', true)->firstOrFail();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $classroom = Classroom::create(['teacher_id' => $teacher->id, 'name' => 'Kelas Atur Tugas', 'code' => 'MS-ATUR01']);
        $classroom->students()->attach($student->id);

        $assignment = $classroom->assignments()->create([
            'name' => 'Tugas Awal', 'case_id' => 'K1', 'book_version_id' => $book->id, 'max_attempts' => 1, 'show_discussion' => true,
        ]);

        // Belum ada percobaan: guru boleh ubah judul, kasus K1 -> K2, dan maksimal percobaan
        $this->actingAs($teacher)
            ->put(route('assignments.update', $assignment), [
                'name' => 'Tugas Seri B Revisi',
                'case_id' => 'K2',
                'book_version_id' => $book->id,
                'due_on' => '2026-12-25',
                'max_attempts' => 3,
                'show_discussion' => '0',
            ])
            ->assertRedirect();

        $assignment->refresh();
        $this->assertSame('Tugas Seri B Revisi', $assignment->name);
        $this->assertSame('K2', $assignment->case_id);
        $this->assertSame(3, $assignment->max_attempts);
        $this->assertFalse((bool) $assignment->show_discussion);

        // Setelah ada percobaan, case_id tidak berubah walau dikirim, pengaturan tenggat/nama tetap bisa diubah
        app(Assessment::class)->start($assignment, $student);
        $this->actingAs($teacher)
            ->put(route('assignments.update', $assignment), [
                'name' => 'Tugas Seri B Final',
                'case_id' => 'K1',
                'book_version_id' => $book->id,
                'due_on' => null,
                'max_attempts' => 4,
                'show_discussion' => '1',
            ])
            ->assertRedirect();

        $assignment->refresh();
        $this->assertSame('Tugas Seri B Final', $assignment->name);
        $this->assertSame('K2', $assignment->case_id);
        $this->assertSame(4, $assignment->max_attempts);

        // Guru bisa menghapus tugas beserta percobaannya secara bersih
        $this->actingAs($teacher)
            ->delete(route('assignments.destroy', $assignment))
            ->assertRedirect();

        $this->assertDatabaseMissing('assignments', ['id' => $assignment->id]);
        $this->assertDatabaseCount('attempts', 0);
    }
}

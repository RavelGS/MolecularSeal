<?php

namespace Tests\Feature;

use App\Models\BookVersion;
use App\Models\Classroom;
use App\Models\User;
use App\Services\Assessment;
use Database\Seeders\BookSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MolecularSealTest extends TestCase
{
    use RefreshDatabase;

    public function test_reader_and_case_api_use_the_same_release_without_answer_keys(): void
    {
        $this->seed(BookSeeder::class);
        $book = BookVersion::where('assignable', true)->firstOrFail();
        $this->get('/ebook')->assertRedirect(route('book.show', [$book, 5]));
        $this->get(route('book.show', [$book, 5]))
            ->assertOk()->assertSee(route('book.show', [$book, 11]), false);
        $this->get(route('book.image', [$book, 5]))->assertOk();
        $this->getJson('/api/book-versions')->assertUnauthorized();
        $this->getJson("/api/book-versions/{$book->slug}/cases/K1")->assertUnauthorized();
        $this->getJson(route('api.book.image', [$book, 5]))->assertUnauthorized();
        Sanctum::actingAs(User::factory()->create());
        $api = $this->getJson("/api/book-versions/{$book->slug}/cases/K1");
        $api->assertOk()->assertJsonCount(10, 'data.required_pages')
            ->assertJsonPath('data.story.0.number', 6)
            ->assertJsonPath('data.story.1.number', 4)
            ->assertJsonMissingPath('data.quizzes.0.correct_answer')
            ->assertJsonMissingPath('data.quizzes.0.explanation');
        $this->get(route('api.book.image', [$book, 5]))->assertOk();
        $this->getJson(route('api.book.image', [$book, 46]))->assertNotFound();
    }

    public function test_password_and_sanctum_token_are_hashed_and_the_token_can_be_revoked(): void
    {
        $password = 'Sandi-Uji-Kuis-92!';
        $member = User::create(['name' => 'Siswa Uji', 'email' => 'auth-user@molecular.test', 'password' => $password]);
        $this->assertNotSame($password, $member->fresh()->password);
        $this->assertTrue(Hash::check($password, $member->fresh()->password));
        $this->postJson('/api/token', ['email' => $member->email, 'password' => 'keliru'])->assertUnprocessable();
        $token = $this->postJson('/api/token', ['email' => $member->email, 'password' => $password])
            ->assertCreated()->assertJsonMissingPath('data.password')->json('data.token');
        [$id, $secret] = explode('|', $token, 2);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $id, 'token' => hash('sha256', $secret)]);
        $this->withToken($token)->getJson('/api/book-versions')->assertOk();
        $this->deleteJson('/api/token')->assertNoContent();
        app('auth')->forgetGuards();
        $this->getJson('/api/book-versions')->assertUnauthorized();
    }

    public function test_offline_sync_retains_device_times_and_grades_once_after_reconnect(): void
    {
        $this->seed(BookSeeder::class);
        $this->freezeTime(function ($time): void {
            $book = BookVersion::where('assignable', true)->firstOrFail();
            $teacher = User::factory()->create(['role' => 'teacher']);
            $student = User::factory()->create();
            $otherStudent = User::factory()->create();
            $classroom = Classroom::create(['teacher_id' => $teacher->id, 'name' => 'XI Offline', 'code' => 'MS-OFFLINE']);
            $classroom->students()->attach([$student->id, $otherStudent->id]);
            $assignment = $classroom->assignments()->create([
                'name' => 'Uji offline', 'case_id' => 'K1', 'book_version_id' => $book->id, 'due_on' => $time->toDateString(),
            ]);
            $start = $time->copy()->addMinute();
            $finish = $start->copy()->addMinutes(4);
            $answers = app(Assessment::class)->required($assignment)->map(fn (array $quiz): array => [
                'quiz_id' => $quiz['quiz_id'], 'choice' => $quiz['quiz_id'] === 'Q01' ? 'A' : $quiz['correct_answer'],
                'answered_at' => $start->copy()->addMinute()->toIso8601String(),
            ])->values()->all();
            $payload = ['sessionId' => (string) Str::uuid(), 'book_version' => $book->slug, 'case_id' => 'K1',
                'started_at' => $start->toIso8601String(), 'finished_at' => $finish->toIso8601String(), 'answers' => $answers];
            Sanctum::actingAs($student);
            $url = "/api/assignments/{$assignment->id}";
            $this->travelTo($time->copy()->addDay());
            $this->postJson("$url/sync", array_replace($payload, ['answers' => array_slice($answers, 0, 1)]))->assertUnprocessable();
            $this->assertDatabaseCount('attempts', 0);
            $result = $this->postJson("$url/sync", $payload)->assertOk()->assertJsonPath('data.score', 90)
                ->assertJsonPath('data.duration_seconds', 240)->assertJsonPath('data.timing_source', 'device')
                ->assertJsonPath('data.answer_log.0.is_correct', false)->json('data');
            $this->postJson("$url/sync", $payload)->assertOk()->assertJsonPath('data', $result);
            $this->assertDatabaseCount('attempts', 1);
            $this->assertDatabaseCount('attempt_answers', 10);
            Sanctum::actingAs($otherStudent);
            $this->postJson("$url/sync", $payload)->assertConflict();
            Sanctum::actingAs($teacher);
            $this->getJson("$url/results")->assertOk()->assertJsonFragment(['duration_seconds' => 240])
                ->assertJsonFragment(['quiz_id' => 'Q01', 'choice' => 'A', 'is_correct' => false]);
        });
    }

    public function test_first_answer_and_replayed_submission_keep_one_result(): void
    {
        $this->seed(BookSeeder::class);
        $book = BookVersion::where('assignable', true)->firstOrFail();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create();
        $outsider = User::factory()->create(['role' => 'teacher']);
        $classroom = Classroom::create(['teacher_id' => $teacher->id, 'name' => 'XI Uji', 'code' => 'MS-TEST']);
        $assignment = $classroom->assignments()->create([
            'name' => 'Uji kasus', 'case_id' => 'K1', 'book_version_id' => $book->id,
        ]);
        Sanctum::actingAs($student);
        $url = "/api/assignments/{$assignment->id}";
        // Legacy step-by-step API routes removed (Unity uses /sync; Web uses /sesi)
        $this->postJson("$url/attempts")->assertNotFound();
        $this->postJson('/api/classes/join', ['code' => 'ms-test'])->assertOk();
        $this->postJson('/api/classes/join', ['code' => 'MS-TEST'])->assertOk();
        $this->assertDatabaseCount('class_memberships', 1);

        // Verify Web /sesi flow keeps first-answer lock & single result intact
        $this->actingAs($student)->post(route('attempt.start', $assignment))->assertRedirect();
        $attempt = $assignment->attempts()->firstOrFail();
        $this->actingAs($student)->post(route('attempt.answer', $attempt), ['quiz_id' => 'Q01', 'choice' => 'A'])->assertRedirect();
        $this->actingAs($student)->post(route('attempt.answer', $attempt), ['quiz_id' => 'Q01', 'choice' => 'B'])->assertRedirect();
        $answers = app(Assessment::class)->required($assignment)->pluck('correct_answer', 'quiz_id')->all();
        $this->actingAs($student)->post(route('attempt.submit', $attempt), ['answers' => $answers])->assertRedirect();
        $this->assertSame(90, $attempt->fresh()->score);
        $this->assertSame('good', $attempt->fresh()->ending);
        $this->assertDatabaseCount('attempt_answers', 10);
        $this->assertDatabaseCount('attempts', 1);

        Sanctum::actingAs($outsider);
        $this->getJson("$url/results")->assertForbidden();
        Sanctum::actingAs($teacher);
        $this->getJson("$url/results")->assertOk()->assertJsonPath('data.students.0.score', 90);
    }

    public function test_classroom_rest_api_crud_and_student_leave_class(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);

        // Teacher REST API CRUD on /api/classes
        Sanctum::actingAs($teacher);
        $this->postJson('/api/classes', ['name' => ''])->assertUnprocessable();
        $created = $this->postJson('/api/classes', ['name' => 'XII IPA 1'])->assertCreated()->json('data');
        $id = $created['id'];
        $code = $created['code'];

        $this->getJson('/api/classes')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'XII IPA 1');
        $this->getJson("/api/classes/{$id}")->assertOk()->assertJsonPath('data.code', $code);
        $this->putJson("/api/classes/{$id}", ['name' => 'XII IPA 1 Revisi', 'rotate_code' => true])
            ->assertOk()->assertJsonPath('data.name', 'XII IPA 1 Revisi');
        $newCode = Classroom::findOrFail($id)->code;
        $this->assertNotSame($code, $newCode);

        // Other teacher cannot view/update/delete
        Sanctum::actingAs($otherTeacher);
        $this->getJson("/api/classes/{$id}")->assertForbidden();
        $this->putJson("/api/classes/{$id}", ['name' => 'Hack'])->assertForbidden();
        $this->deleteJson("/api/classes/{$id}")->assertForbidden();

        // Student joins, lists, and leaves class
        Sanctum::actingAs($student);
        $this->postJson('/api/classes/join', ['code' => $newCode])->assertOk();
        $this->getJson('/api/classes')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
        $this->deleteJson("/api/classes/{$id}/leave")->assertNoContent();
        $this->getJson('/api/classes')->assertOk()->assertJsonCount(0, 'data');

        // Teacher deletes empty class
        Sanctum::actingAs($teacher);
        $this->deleteJson("/api/classes/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('classes', ['id' => $id]);
    }

    public function test_guest_token_only_opens_its_class_and_replays_the_same_teacher_result(): void
    {
        $this->seed(BookSeeder::class);
        $book = BookVersion::where('assignable', true)->firstOrFail();
        $teacher = User::factory()->create(['role' => 'teacher', 'password' => 'Uji-pass-2026!']);
        $this->postJson('/api/token', ['client' => 'unity_student', 'email' => $teacher->email, 'password' => 'Uji-pass-2026!'])->assertForbidden();
        $classroom = Classroom::create(['teacher_id' => $teacher->id, 'name' => 'Kelas satu', 'code' => 'MS-GUEST']);
        $outside = Classroom::create(['teacher_id' => $teacher->id, 'name' => 'Kelas lain', 'code' => 'MS-OTHER']);
        $task = ['name' => 'Kuis tamu', 'case_id' => 'K2', 'book_version_id' => $book->id];
        $assignment = $classroom->assignments()->create($task);
        $other = $outside->assignments()->create($task);
        $this->postJson('/api/guest/join', ['name' => 'Tamu', 'code' => 'INVALID'])->assertUnprocessable();
        $join = ['name' => 'Tamu uji', 'code' => ' ms-guest '];
        $guest = $this->postJson('/api/guest/join', $join)->assertCreated()->json('data');
        $otherGuest = $this->postJson('/api/guest/join', $join)->assertCreated()->json('data');
        $this->assertNotSame($guest['guest_id'], $otherGuest['guest_id']);
        $uri = "/api/guest/assignments/{$assignment->id}";
        $this->withToken($guest['token'])->getJson('/api/guest/assignments')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/book-versions')->assertForbidden();
        $this->getJson("/api/guest/assignments/{$other->id}/case")->assertForbidden();
        $this->getJson("$uri/case")->assertOk()->assertJsonPath('data.case_id', 'K2')->assertJsonCount(10, 'data.required_pages')
            ->assertJsonMissingPath('data.quizzes.0.correct_answer')->assertJsonMissingPath('data.quizzes.0.correct_option_id');
        $this->get("$uri/pages/5/image")->assertOk();
        $this->getJson("$uri/pages/46/image")->assertNotFound();
        $start = now()->addSecond();
        $finish = $start->copy()->addMinute();
        $answers = app(Assessment::class)->required($assignment)->map(fn (array $quiz): array => [
            'quiz_id' => $quiz['quiz_id'], 'choice' => $quiz['correct_answer'], 'answered_at' => $start->toIso8601String(),
        ])->values()->all();
        $payload = ['sessionId' => (string) Str::uuid(), 'book_version' => $book->slug, 'case_id' => 'K2',
            'started_at' => $start->toIso8601String(), 'finished_at' => $finish->toIso8601String(), 'answers' => $answers];
        $this->postJson("$uri/sync", $payload)->assertOk()->assertJsonPath('data.score', 100);
        $this->postJson("$uri/sync", $payload)->assertOk()->assertJsonPath('data.sessionId', $payload['sessionId']);
        $this->assertDatabaseCount('attempts', 1);
        $this->assertDatabaseCount('attempt_answers', 10);
        app('auth')->forgetGuards();
        $this->withToken($otherGuest['token'])->postJson("$uri/sync", $payload)->assertConflict();
        app('auth')->forgetGuards();
        $this->actingAs($teacher)->get(route('assignments.results', $assignment))->assertOk()->assertSee('Tamu uji')->assertSee('100');
    }

    public function test_editor_preserves_uploaded_image_bytes_in_a_draft_and_locks_after_publish(): void
    {
        Storage::fake('local');
        $this->seed(BookSeeder::class);
        $source = BookVersion::where('assignable', true)->firstOrFail();
        $user = User::factory()->create(['role' => 'editor']);
        $this->actingAs($user)
            ->post(route('editor.draft', $source), ['title' => 'Edisi Uji', 'slug' => 'edisi-uji'])
            ->assertRedirect();
        $draft = BookVersion::where('slug', 'edisi-uji')->firstOrFail();
        $page = $draft->pages()->where('number', 5)->firstOrFail();
        $areas = array_map(fn (array $link): array => array_slice($link, 2), $page->links);
        $original = resource_path('book/images/marker-5.jpg');
        $payload = ['image' => new UploadedFile($original, 'halaman.jpg', 'image/jpeg', test: true), 'areas' => json_encode($areas)];
        $this->post(route('editor.upload', [$draft, 5]), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(file_get_contents($original), Storage::disk('local')->get($page->fresh()->image_path));
        $this->assertSame([0, 0, 1, 1], $page->fresh()->frame);
        $this->post(route('editor.publish', $draft))->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('editor.upload', [$draft, 5]), $payload)->assertConflict();
    }
}

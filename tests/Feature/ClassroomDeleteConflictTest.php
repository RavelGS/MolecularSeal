<?php

namespace Tests\Feature;

use App\Models\BookVersion;
use App\Models\Classroom;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClassroomDeleteConflictTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_cannot_delete_class_that_still_has_assignments(): void
    {
        $this->seed(BookSeeder::class);
        $book = BookVersion::where('assignable', true)->firstOrFail();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);

        Sanctum::actingAs($teacher);
        $class = $this->postJson('/api/classes', ['name' => 'XII IPA 2'])->assertCreated()->json('data');
        $assignment = $this->postJson("/api/classes/{$class['id']}/assignments", [
            'name' => 'Tugas pembekuan', 'case_id' => 'K1', 'book_version_id' => $book->id, 'max_attempts' => 1, 'show_discussion' => false,
        ])->assertCreated()->json('data');

        $this->deleteJson("/api/classes/{$class['id']}")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Kelas yang masih memiliki tugas tidak dapat dihapus.');
        $this->assertDatabaseHas('classes', ['id' => $class['id'], 'name' => 'XII IPA 2']);
        $this->assertDatabaseHas('assignments', ['id' => $assignment['id'], 'class_id' => $class['id']]);
        $this->getJson("/api/classes/{$class['id']}")->assertOk()->assertJsonPath('data.assignments_count', 1);

        // Guru tidak dapat memakai rute keluar milik siswa; siswa tetap dapat keluar dari kelas yang masih bertugas.
        $this->deleteJson("/api/classes/{$class['id']}/leave")->assertForbidden();
        Sanctum::actingAs($student);
        $this->postJson('/api/classes/join', ['code' => $class['code']])->assertOk();
        $this->deleteJson("/api/classes/{$class['id']}/leave")->assertNoContent();
        $this->assertDatabaseMissing('class_memberships', ['class_id' => $class['id'], 'user_id' => $student->id]);
        $this->assertDatabaseHas('classes', ['id' => $class['id']]);
    }

    public function test_class_can_be_deleted_after_its_assignments_are_removed(): void
    {
        $this->seed(BookSeeder::class);
        $book = BookVersion::where('assignable', true)->firstOrFail();
        $teacher = User::factory()->create(['role' => 'teacher']);
        Sanctum::actingAs($teacher);
        $class = $this->postJson('/api/classes', ['name' => 'XII IPA 3'])->assertCreated()->json('data');
        $classroom = Classroom::findOrFail($class['id']);
        $classroom->assignments()->create([
            'name' => 'Tugas sementara', 'case_id' => 'K2', 'book_version_id' => $book->id,
        ]);

        $this->deleteJson("/api/classes/{$class['id']}")->assertStatus(409);
        $this->assertDatabaseHas('classes', ['id' => $class['id']]);

        $classroom->assignments()->delete();
        $this->deleteJson("/api/classes/{$class['id']}")->assertNoContent();
        $this->assertDatabaseMissing('classes', ['id' => $class['id']]);
        $this->assertDatabaseMissing('assignments', ['class_id' => $class['id']]);
        $this->getJson("/api/classes/{$class['id']}")->assertNotFound();
    }

    public function test_other_teacher_gets_403_before_the_409_conflict(): void
    {
        $this->seed(BookSeeder::class);
        $book = BookVersion::where('assignable', true)->firstOrFail();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $classroom = Classroom::create(['teacher_id' => $teacher->id, 'name' => 'XII IPA 4', 'code' => 'MS-OTHER-TEACHER']);
        $classroom->assignments()->create(['name' => 'Tugas', 'case_id' => 'K1', 'book_version_id' => $book->id]);

        Sanctum::actingAs($otherTeacher);
        $this->deleteJson("/api/classes/{$classroom->id}")->assertForbidden();
        $this->assertDatabaseHas('classes', ['id' => $classroom->id]);

        Sanctum::actingAs($teacher);
        $this->deleteJson("/api/classes/{$classroom->id}")->assertStatus(409);
        $this->assertDatabaseHas('classes', ['id' => $classroom->id]);
    }
}

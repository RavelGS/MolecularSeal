<?php

namespace Database\Seeders;

use App\Models\BookVersion;
use App\Models\Classroom;
use App\Models\User;
use App\Services\Assessment;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(Assessment $assessment): void
    {
        $password = 'MolecularDemo-0818!';
        $teacher = User::firstOrCreate(['email' => 'guru@molecular.test'], ['name' => 'Guru Demo', 'role' => 'teacher', 'password' => $password]);
        User::firstOrCreate(['email' => 'siswa@molecular.test'], ['name' => 'Siswa Demo', 'role' => 'student', 'password' => $password]);
        User::firstOrCreate(['email' => 'editor@molecular.test'], ['name' => 'Tim Konten Demo', 'role' => 'editor', 'password' => $password]);
        $completed = User::firstOrCreate(['email' => 'alya@molecular.test'], ['name' => 'Alya (contoh)', 'role' => 'student', 'password' => $password]);
        $inProgress = User::firstOrCreate(['email' => 'bagas@molecular.test'], ['name' => 'Bagas (contoh)', 'role' => 'student', 'password' => $password]);
        $unstarted = User::firstOrCreate(['email' => 'citra@molecular.test'], ['name' => 'Citra (contoh)', 'role' => 'student', 'password' => $password]);
        $classroom = Classroom::firstOrCreate(['code' => 'MS-IPA2'], ['teacher_id' => $teacher->id, 'name' => 'XI IPA 2']);
        $classroom->students()->syncWithoutDetaching([$completed->id, $inProgress->id, $unstarted->id]);
        $version = BookVersion::where('assignable', true)->where('status', 'published')->oldest('id')->firstOrFail();
        $assignment = $classroom->assignments()->firstOrCreate(['name' => 'Pengamatan awal hemostasis'], [
            'book_version_id' => $version->id, 'case_id' => 'K1', 'max_attempts' => 2,
        ]);
        if (!$assignment->attempts()->where('user_id', $completed->id)->exists()) {
            $correct = $assessment->required($assignment)->pluck('correct_answer', 'quiz_id')->all();
            $correct['Q16'] = 'A';
            $assessment->submit($assessment->start($assignment, $completed), $correct);
        }
        if (!$assignment->attempts()->where('user_id', $inProgress->id)->exists()) {
            $assessment->record($assessment->start($assignment, $inProgress), 'Q01', 'B');
        }
    }
}

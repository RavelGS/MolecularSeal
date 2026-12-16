<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Attempt;
use App\Models\AttemptAnswer;
use App\Models\BookVersion;
use App\Models\Classroom;
use App\Models\ClassroomGuest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->role === 'admin') {
            return redirect()->route('practice.index');
        }
        if ($user->role === 'editor') {
            return redirect()->route('editor.index');
        }
        if ($user->role === 'teacher') {
            $classes = Classroom::where('teacher_id', $user->id)
                ->withCount(['students', 'guests'])
                ->with(['students:id,name,email', 'guests:id,class_id,name', 'assignments' => fn ($q) => $q->withCount('attempts')])
                ->orderBy('name')
                ->get();
            $versions = BookVersion::where('status', 'published')->where('assignable', true)
                ->orderByRaw('case when slug = ? then 0 else 1 end', [BookVersion::MS60_EBOOK])
                ->orderBy('title')
                ->get();

            return view('classrooms.teacher', compact('classes', 'versions'));
        }

        $classes = $user->classrooms()->with(['assignments.bookVersion', 'assignments.attempts' => fn ($query) => $query->where('user_id', $user->id)->orderByDesc('ordinal')])->orderBy('name')->get();

        return view('classrooms.student', compact('classes'));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()->role === 'teacher', 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:80']]);
        $classroom = Classroom::create($data + ['teacher_id' => $request->user()->id, 'code' => $this->code()]);

        return $request->routeIs('api.*')
            ? response()->json(['data' => $classroom], 201)
            : back()->with('status', "Kelas {$classroom->name} dibuat.");
    }

    public function rotate(Request $request, Classroom $classroom): RedirectResponse
    {
        $this->owner($request->user(), $classroom);
        $classroom->update(['code' => $this->code()]);

        return back()->with('status', 'Kode kelas telah diganti.');
    }

    public function join(Request $request): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $classroom = Classroom::where('code', Str::upper($data['code']))->first();
        if (!$classroom) {
            throw ValidationException::withMessages(['code' => 'Kode kelas tidak ditemukan.']);
        }
        $this->enrollStudent($classroom, $request->user());

        return $request->routeIs('api.*')
            ? response()->json(['data' => ['id' => $classroom->id, 'name' => $classroom->name]])
            : back()->with('status', "Anda sudah bergabung di kelas {$classroom->name}.");
    }

    public function addStudent(Request $request, Classroom $classroom): RedirectResponse
    {
        $this->owner($request->user(), $classroom);
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $student = User::where('email', $data['email'])->where('role', 'student')->first();
        if (!$student) {
            throw ValidationException::withMessages(['email' => 'Akun mahasiswa belum ditemukan.']);
        }
        $this->enrollStudent($classroom, $student);

        return back()->with('status', 'Mahasiswa sudah terdaftar di kelas.');
    }

    private function enrollStudent(Classroom $classroom, User $student): void
    {
        $classroom->students()->newPivotStatement()->insertOrIgnore([
            'class_id' => $classroom->id, 'user_id' => $student->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function assignment(Request $request, Classroom $classroom): JsonResponse|RedirectResponse
    {
        $this->owner($request->user(), $classroom);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'case_id' => ['required', Rule::in(['K1', 'K2'])],
            'book_version_id' => ['required', 'integer', Rule::exists('book_versions', 'id')->where('status', 'published')->where('assignable', true)],
            'due_on' => ['nullable', 'date_format:Y-m-d'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:5'],
            'show_discussion' => ['required', 'boolean'],
        ]);
        $assignment = $classroom->assignments()->create($data);

        return $request->routeIs('api.*')
            ? response()->json(['data' => $assignment], 201)
            : back()->with('status', "Tugas {$assignment->name} dibuat.");
    }

    public function updateAssignment(Request $request, Assignment $assignment): RedirectResponse
    {
        $this->owner($request->user(), $assignment->classroom);
        $hasAttempts = $assignment->attempts()->exists();
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'due_on' => ['nullable', 'date_format:Y-m-d'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:5'],
            'show_discussion' => ['required', 'boolean'],
        ];
        if (!$hasAttempts) {
            $rules['case_id'] = ['required', Rule::in(['K1', 'K2'])];
            $rules['book_version_id'] = ['required', 'integer', Rule::exists('book_versions', 'id')->where('status', 'published')->where('assignable', true)];
        }
        $data = $request->validate($rules);
        $assignment->update($data);

        return back()->with('status', "Pengaturan tugas {$assignment->name} diperbarui.");
    }

    public function destroyAssignment(Request $request, Assignment $assignment): RedirectResponse
    {
        $this->owner($request->user(), $assignment->classroom);
        $name = $assignment->name;
        DB::transaction(function () use ($assignment): void {
            AttemptAnswer::whereIn('attempt_id', $assignment->attempts()->select('id'))->delete();
            $assignment->attempts()->delete();
            $assignment->delete();
        });

        return back()->with('status', "Tugas {$name} berhasil dihapus.");
    }

    public function results(Request $request, Assignment $assignment): JsonResponse|View
    {
        $this->owner($request->user(), $assignment->classroom);
        $students = $assignment->classroom->students()->orderBy('name')->get();
        $guests = ClassroomGuest::where('class_id', $assignment->class_id)->orderBy('name')->get();
        $byParticipant = $assignment->attempts()->with('answers')->orderByDesc('ordinal')->get()->groupBy(
            fn ($attempt): string => $attempt->user_id === null ? 'guest-'.$attempt->classroom_guest_id : 'student-'.$attempt->user_id,
        );
        $rows = $students->toBase()->concat($guests)->map(function (User|ClassroomGuest $participant) use ($byParticipant): array {
            $guest = $participant instanceof ClassroomGuest;
            $history = $byParticipant->get(($guest ? 'guest-' : 'student-').$participant->id, collect());
            $latest = $history->first();

            return [
                'id' => $participant->id,
                'name' => $participant->name,
                'guest' => $guest,
                'status' => match (true) {
                    $latest?->submitted_at !== null => 'finished',
                    $latest !== null => 'progress',
                    default => 'idle',
                },
                'score' => $latest?->score,
                'ending' => $latest?->ending,
                'history' => $history->map(fn ($attempt): array => $attempt->only(['ordinal', 'score', 'ending'])
                    + $attempt->timeline() + ['answers' => $attempt->answerLog(true)])->all(),
            ];
        });
        $mistakes = AttemptAnswer::query()->where('is_correct', false)->whereIn('attempt_id', $assignment->attempts()->select('id')->whereNotNull('submitted_at'))
            ->selectRaw('quiz_id, COUNT(*) AS total')->groupBy('quiz_id')->orderByDesc('total')->orderBy('quiz_id')->limit(5)->get();

        return $request->routeIs('api.*')
            ? response()->json(['data' => ['assignment' => $assignment->name, 'students' => $rows, 'common_mistakes' => $mistakes]])
            : view('classrooms.results', compact('assignment', 'rows', 'mistakes'));
    }

    public function assignments(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'student', 403);
        $assignments = Assignment::whereIn('class_id', $user->classrooms()->select('classes.id'))
            ->with(['bookVersion:id,slug,title', 'classroom:id,name', 'attempts' => fn ($query) => $query->where('user_id', $user->id)->with('answers')->orderByDesc('ordinal')])
            ->latest()->get();
        foreach ($assignments as $assignment) {
            foreach ($assignment->attempts as $attempt) {
                $attempt->setAttribute('answer_log', $attempt->answerLog((bool) $attempt->submitted_at && $assignment->show_discussion));
                $attempt->unsetRelation('answers');
            }
        }

        return response()->json(['data' => $assignments]);
    }

    public function apiIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->role === 'teacher') {
            $classes = Classroom::where('teacher_id', $user->id)
                ->withCount(['students', 'assignments'])
                ->orderBy('name')
                ->get();

            return response()->json(['data' => $classes]);
        }
        abort_unless($user->role === 'student', 403);
        $classes = $user->classrooms()
            ->select('classes.id', 'classes.name', 'classes.code')
            ->withCount('assignments')
            ->orderBy('classes.name')
            ->get();

        return response()->json(['data' => $classes]);
    }

    public function apiShow(Request $request, Classroom $classroom): JsonResponse
    {
        $this->owner($request->user(), $classroom);
        $classroom->loadCount(['students', 'assignments'])->load('assignments');

        return response()->json(['data' => $classroom]);
    }

    public function apiUpdate(Request $request, Classroom $classroom): JsonResponse
    {
        $this->owner($request->user(), $classroom);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'rotate_code' => ['sometimes', 'boolean'],
        ]);
        $updates = ['name' => $data['name']];
        if (!empty($data['rotate_code'])) {
            $updates['code'] = $this->code();
        }
        $classroom->update($updates);

        return response()->json(['data' => $classroom->fresh()]);
    }

    public function apiDestroy(Request $request, Classroom $classroom): JsonResponse
    {
        $this->owner($request->user(), $classroom);
        if ($classroom->assignments()->exists()) {
            return response()->json([
                'message' => 'Kelas yang masih memiliki tugas tidak dapat dihapus.',
            ], 409);
        }
        $classroom->delete();

        return response()->json(null, 204);
    }

    public function removeStudent(Request $request, Classroom $classroom, User $student): RedirectResponse
    {
        $this->owner($request->user(), $classroom);
        DB::transaction(function () use ($classroom, $student): void {
            $classroom->students()->detach($student->id);
            Attempt::where('user_id', $student->id)
                ->whereIn('assignment_id', $classroom->assignments()->select('id'))
                ->whereNull('submitted_at')
                ->delete();
        });

        return back()->with('status', "Mahasiswa {$student->name} dikeluarkan dari kelas.");
    }

    public function removeGuest(Request $request, Classroom $classroom, ClassroomGuest $guest): RedirectResponse
    {
        $this->owner($request->user(), $classroom);
        abort_unless($guest->class_id === $classroom->id, 404);
        DB::transaction(function () use ($guest): void {
            $guest->tokens()->delete();
            Attempt::where('classroom_guest_id', $guest->id)->delete();
            $guest->delete();
        });

        return back()->with('status', "Tamu {$guest->name} dihapus dari daftar kelas.");
    }

    public function leave(Request $request, Classroom $classroom): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'student', 403);
        DB::transaction(function () use ($user, $classroom): void {
            $user->classrooms()->detach($classroom->id);
            Attempt::where('user_id', $user->id)
                ->whereIn('assignment_id', $classroom->assignments()->select('id'))
                ->whereNull('submitted_at')
                ->delete();
        });

        return response()->json(null, 204);
    }

    private function owner(User $user, Classroom $classroom): void
    {
        abort_unless($user->role === 'teacher' && $classroom->teacher_id === $user->id, 403);
    }

    private function code(): string
    {
        return 'MS-'.Str::upper(Str::random(12));
    }
}

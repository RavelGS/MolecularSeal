<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Attempt;
use App\Models\Classroom;
use App\Models\ClassroomGuest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ClassroomGuestController extends Controller
{
    public function join(Request $request): JsonResponse
    {
        $request->merge([
            'name' => is_string($request->input('name')) ? trim($request->input('name')) : $request->input('name'),
            'code' => is_string($request->input('code')) ? Str::upper(trim($request->input('code'))) : $request->input('code'),
        ]);
        $data = $request->validate(['name' => ['nullable', 'string', 'max:100'], 'code' => ['required', 'string', 'max:20']]);

        $session = DB::transaction(function () use ($data): array {
            $class = Classroom::where('code', $data['code'])->lockForUpdate()->first();
            if (!$class) {
                throw ValidationException::withMessages(['code' => 'Kode kelas tidak ditemukan.']);
            }
            $name = $data['name'] ?? '';
            $guest = ClassroomGuest::create(['class_id' => $class->id, 'name' => $name === '' ? 'Anonim' : $name]);

            return [
                'guest_id' => $guest->id,
                'class_name' => $class->name,
                'role' => 'guest',
                'token' => $guest->createToken('Molecular Seal Guest', ['classroom-guest'])->plainTextToken,
            ];
        });

        return response()->json(['data' => $session], 201);
    }

    public function assignments(Request $request): JsonResponse
    {
        $guest = $this->guest($request);
        $assignments = $guest->classroom->assignments()
            ->with(['bookVersion:id,slug,title', 'classroom:id,name', 'attempts' => fn ($query) => $query
                ->where('classroom_guest_id', $guest->id)->with('answers')->orderByDesc('ordinal')])
            ->latest()->get();
        foreach ($assignments as $assignment) {
            foreach ($assignment->attempts as $attempt) {
                $attempt->setAttribute('answer_log', $attempt->answerLog(false));
                $attempt->unsetRelation('answers');
            }
        }

        return response()->json(['data' => $assignments]);
    }

    public function show(Request $request, Assignment $assignment, BookController $books): JsonResponse
    {
        $this->allowAssignment($request, $assignment);

        return $books->guestCase($assignment);
    }

    public function image(Request $request, Assignment $assignment, int $number, BookController $books): BinaryFileResponse
    {
        $this->allowAssignment($request, $assignment);

        return $books->assignmentImage($assignment->bookVersion, $number);
    }

    public function sync(Request $request, Assignment $assignment, AttemptController $attempts): JsonResponse
    {
        $this->allowAssignment($request, $assignment);

        return $attempts->sync($request, $assignment);
    }

    public function leave(Request $request): JsonResponse
    {
        $guest = $this->guest($request);
        DB::transaction(function () use ($guest): void {
            $guest->tokens()->delete();
            Attempt::where('classroom_guest_id', $guest->id)->whereNull('submitted_at')->delete();
            if (!Attempt::where('classroom_guest_id', $guest->id)->exists()) {
                $guest->delete();
            }
        });

        return response()->json(['data' => ['left' => true]]);
    }

    private function guest(Request $request): ClassroomGuest
    {
        $guest = $request->user();
        abort_unless($guest instanceof ClassroomGuest && $guest->tokenCan('classroom-guest'), 403);

        return $guest;
    }

    private function allowAssignment(Request $request, Assignment $assignment): void
    {
        abort_unless($this->guest($request)->class_id === $assignment->class_id, 403);
    }
}

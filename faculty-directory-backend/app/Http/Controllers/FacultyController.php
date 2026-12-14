<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/* Admin side for faculty members (UC6 add, UC7 update, UC8 delete; FR13 to FR18). */
class FacultyController extends Controller
{
    public function addFaculty(Request $request): JsonResponse
    {
        $data = $this->validated($request, null);

        $faculty = DB::transaction(function () use ($request, $data) {
            $faculty = Faculty::create([
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'title' => $data['title'] ?? null,
                'expertise' => $data['expertise'] ?? null,
                'department_id' => $data['department_id'],
                'photo_url' => $request->hasFile('photo') ? $this->storePhoto($request) : null,
            ]);
            $faculty->assignCourse($data['course_ids'] ?? []);

            return $faculty;
        });

        return response()->json($faculty->getProfile(), 201);
    }

    public function updateFaculty(Request $request, int $id): JsonResponse
    {
        $faculty = Faculty::find($id);
        if (! $faculty) {
            return response()->json(['message' => 'This faculty member no longer exists.'], 404);
        }

        $data = $this->validated($request, $faculty);
        $oldPhoto = $faculty->photo_url;

        DB::transaction(function () use ($request, $data, $faculty) {
            $faculty->fill([
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'title' => $data['title'] ?? null,
                'expertise' => $data['expertise'] ?? null,
                'department_id' => $data['department_id'],
            ]);

            if ($request->hasFile('photo')) {
                $faculty->photo_url = $this->storePhoto($request);
            } elseif ($request->boolean('remove_photo')) {
                $faculty->photo_url = null;
            }

            $faculty->save();
            $faculty->assignCourse($data['course_ids'] ?? []);
        });

        if ($oldPhoto && $oldPhoto !== $faculty->photo_url) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return response()->json($faculty->fresh()->getProfile());
    }

    public function deleteFaculty(int $id)
    {
        $faculty = Faculty::find($id);
        if (! $faculty) {
            return response()->json(['message' => 'This faculty member no longer exists.'], 404);
        }

        $photo = $faculty->photo_url;

        DB::transaction(function () use ($faculty) {
            $faculty->courses()->detach();   // FR18: remove the course links too
            $faculty->delete();
        });

        if ($photo) {
            Storage::disk('public')->delete($photo);
        }

        return response()->noContent();
    }

    private function validated(Request $request, ?Faculty $current): array
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150',
                Rule::unique('faculty', 'email')->ignore($current?->faculty_id, 'faculty_id')],   // BR4
            'title' => ['nullable', 'string', 'max:50'],
            'expertise' => ['nullable', 'string', 'max:2000'],
            'department_id' => ['required', 'integer', 'exists:department,department_id'],
            'course_ids' => ['nullable', 'array'],
            'course_ids.*' => ['integer', 'distinct', 'exists:course,course_id'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:1024'],                    // 1 MB
        ], [
            'full_name.required' => 'Full name is required.',
            'email.required' => 'Email is required.',
            'email.email' => 'Enter a valid email address.',
            'email.unique' => 'This email is already used.',
            'department_id.required' => 'Choose a department.',
            'department_id.exists' => 'Choose a department.',
            'photo.mimes' => 'The photo must be a JPG or PNG file.',
            'photo.max' => 'The photo must be 1 MB or smaller.',
        ]);

        /* BR5: only courses of the faculty member's own university. */
        $ids = array_values(array_unique(array_map('intval', $data['course_ids'] ?? [])));
        if ($ids) {
            $universityId = Department::find($data['department_id'])->university_id;
            $wrong = Course::whereIn('course_id', $ids)->where('university_id', '!=', $universityId)->exists();
            if ($wrong) {
                throw ValidationException::withMessages([
                    'course_ids' => ['Courses must belong to the same university.'],
                ]);
            }
        }
        $data['course_ids'] = $ids;

        return $data;
    }

    private function storePhoto(Request $request): string
    {
        return $request->file('photo')->store('faculty-photos', 'public');
    }
}

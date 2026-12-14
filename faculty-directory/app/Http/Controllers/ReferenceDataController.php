<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\University;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/* Admin side for universities, departments and courses (UC9, UC10, UC11; FR19 to FR22).
   Each method handles POST (add), PUT (update) and DELETE (delete) for its entity. */
class ReferenceDataController extends Controller
{
    private const GONE = 'This record no longer exists.';

    public function manageUniversity(Request $request, ?int $id = null)
    {
        $row = $id ? University::find($id) : null;
        if ($id && ! $row) {
            return response()->json(['message' => self::GONE], 404);
        }

        if ($request->isMethod('delete')) {
            if ($row->departments()->exists() || $row->courses()->exists()) {          // BR6
                return $this->blocked('This university still has departments or courses, so it cannot be deleted.');
            }
            $row->delete();

            return response()->noContent();
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('university', 'name')->ignore($id, 'university_id')],
            'city' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'string', 'max:200'],
        ], [
            'name.required' => 'This field is required.',
            'name.unique' => 'This university already exists.',
        ]);

        $row = $row ?? new University();
        $row->fill($data)->save();

        return response()->json($row->fresh(), $id ? 200 : 201);
    }

    public function manageDepartment(Request $request, ?int $id = null)
    {
        $row = $id ? Department::find($id) : null;
        if ($id && ! $row) {
            return response()->json(['message' => self::GONE], 404);
        }

        if ($request->isMethod('delete')) {
            if ($row->faculty()->exists()) {                                             // BR6
                return $this->blocked('This department still has faculty members, so it cannot be deleted.');
            }
            $row->delete();

            return response()->noContent();
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150',
                Rule::unique('department', 'name')
                    ->where('university_id', $request->input('university_id'))
                    ->ignore($id, 'department_id')],
            'university_id' => ['required', 'integer', 'exists:university,university_id'],
        ], [
            'name.required' => 'This field is required.',
            'name.unique' => 'This university already has a department with this name.',
            'university_id.required' => 'This field is required.',
            'university_id.exists' => 'Choose a university.',
        ]);

        /* BR5: a move would leave faculty teaching courses of another university. */
        if ($row && (int) $row->university_id !== (int) $data['university_id']) {
            $linked = Faculty::where('department_id', $row->department_id)->whereHas('courses')->exists();
            if ($linked) {
                throw ValidationException::withMessages([
                    'university_id' => ['Remove the course links before moving to another university.'],
                ]);
            }
        }

        $row = $row ?? new Department();
        $row->fill($data)->save();

        return response()->json($row->fresh(), $id ? 200 : 201);
    }

    public function manageCourse(Request $request, ?int $id = null)
    {
        $row = $id ? Course::find($id) : null;
        if ($id && ! $row) {
            return response()->json(['message' => self::GONE], 404);
        }

        if ($request->isMethod('delete')) {
            DB::transaction(function () use ($row) {
                $row->faculty()->detach();                                                 // FR18
                $row->delete();
            });

            return response()->noContent();
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20',
                Rule::unique('course', 'code')
                    ->where('university_id', $request->input('university_id'))
                    ->ignore($id, 'course_id')],
            'name' => ['required', 'string', 'max:150'],
            'university_id' => ['required', 'integer', 'exists:university,university_id'],
        ], [
            'code.required' => 'This field is required.',
            'code.unique' => 'This university already uses this course code.',
            'name.required' => 'This field is required.',
            'university_id.required' => 'This field is required.',
            'university_id.exists' => 'Choose a university.',
        ]);

        if ($row && (int) $row->university_id !== (int) $data['university_id'] && $row->faculty()->exists()) {
            throw ValidationException::withMessages([
                'university_id' => ['Remove the course links before moving to another university.'],
            ]);
        }

        $row = $row ?? new Course();
        $row->fill($data)->save();

        return response()->json($row->fresh(), $id ? 200 : 201);
    }

    private function blocked(string $message): JsonResponse
    {
        return response()->json(['message' => $message], 409);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\University;
use App\Support\Like;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/* Public, read-only side (UC1 to UC4, FR1 to FR8). */
class SearchController extends Controller
{
    /**
     * UC1 search and UC2 filter in one call.
     * q          : faculty name, course name, or course code
     * filters    : university_id, department_id, expertise (partial match)
     */
    public function search(Request $request): JsonResponse
    {
        $query = Faculty::query()->with(['department.university', 'courses']);

        $text = trim((string) $request->query('q', ''));
        if ($text !== '') {
            $like = Like::contains($text);
            $query->where(function ($w) use ($like) {
                $w->whereRaw("faculty.full_name LIKE ? ESCAPE '!'", [$like])
                    ->orWhereHas('courses', function ($c) use ($like) {
                        $c->whereRaw("course.name LIKE ? ESCAPE '!'", [$like])
                            ->orWhereRaw("course.code LIKE ? ESCAPE '!'", [$like]);
                    });
            });
        }

        if ($request->filled('university_id')) {
            $universityId = (int) $request->query('university_id');
            $query->whereHas('department', fn ($d) => $d->where('university_id', $universityId));
        }

        if ($request->filled('department_id')) {
            $query->where('faculty.department_id', (int) $request->query('department_id'));
        }

        $expertise = trim((string) $request->query('expertise', ''));
        if ($expertise !== '') {
            $query->whereRaw("faculty.expertise LIKE ? ESCAPE '!'", [Like::contains($expertise)]);
        }

        $page = $query->orderBy('full_name')->orderBy('faculty_id')->paginate(10);

        /* paginate(10) already returns data, current_page, last_page and total. */
        return response()->json($page->through(fn (Faculty $f) => $f->getProfile()));
    }

    /** UC3 view profile (FR7, FR8). */
    public function viewProfile(int $id): JsonResponse
    {
        $faculty = Faculty::with(['department.university', 'courses'])->find($id);

        if (! $faculty) {
            return response()->json(['message' => 'This faculty member no longer exists.'], 404);
        }

        return response()->json($faculty->getProfile());
    }

    /** UC4 browse universities (FR5). */
    public function browseUniversities(): JsonResponse
    {
        return response()->json(University::orderBy('name')->get());
    }

    public function departments(Request $request): JsonResponse
    {
        $query = Department::query();
        if ($request->filled('university_id')) {
            $query->where('university_id', (int) $request->query('university_id'));
        }

        return response()->json($query->orderBy('name')->get());
    }

    public function courses(Request $request): JsonResponse
    {
        $query = Course::query();
        if ($request->filled('university_id')) {
            $query->where('university_id', (int) $request->query('university_id'));
        }

        return response()->json($query->orderBy('name')->get());
    }
}

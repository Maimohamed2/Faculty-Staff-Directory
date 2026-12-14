<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class Faculty extends Model
{
    protected $table = 'faculty';
    protected $primaryKey = 'faculty_id';
    public $timestamps = false;
    protected $fillable = ['full_name', 'email', 'title', 'expertise', 'photo_url', 'department_id'];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'faculty_course', 'faculty_id', 'course_id');
    }

    /** Class diagram: Faculty.getProfile(). The JSON shape is defined in API.md. */
    public function getProfile(): array
    {
        $this->loadMissing(['department.university', 'courses']);
        $department = $this->department;
        $university = $department->university;

        return [
            'faculty_id' => $this->faculty_id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'title' => $this->title,
            'expertise' => $this->expertise,
            'photo_url' => $this->photo_url ? Storage::disk('public')->url($this->photo_url) : null,
            'department_id' => $this->department_id,
            'department' => [
                'department_id' => $department->department_id,
                'name' => $department->name,
                'university_id' => $department->university_id,
            ],
            'university' => [
                'university_id' => $university->university_id,
                'name' => $university->name,
            ],
            'courses' => $this->courses->sortBy('code')->values()->map(fn ($c) => [
                'course_id' => $c->course_id,
                'code' => $c->code,
                'name' => $c->name,
            ])->all(),
        ];
    }

    /** Class diagram: Faculty.assignCourse(). Replaces the course links (no ids = no courses). */
    public function assignCourse(array $courseIds): void
    {
        $this->courses()->sync($courseIds);
    }
}

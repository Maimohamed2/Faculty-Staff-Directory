<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Course extends Model
{
    protected $table = 'course';
    protected $primaryKey = 'course_id';
    public $timestamps = false;
    protected $fillable = ['code', 'name', 'university_id'];

    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class, 'university_id');
    }

    public function faculty(): BelongsToMany
    {
        return $this->belongsToMany(Faculty::class, 'faculty_course', 'course_id', 'faculty_id');
    }

    /** Class diagram: Course.getFaculty() */
    public function getFaculty()
    {
        return $this->faculty()->orderBy('full_name')->get();
    }
}

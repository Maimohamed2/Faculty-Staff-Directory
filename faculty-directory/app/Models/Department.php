<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $table = 'department';
    protected $primaryKey = 'department_id';
    public $timestamps = false;
    protected $fillable = ['name', 'university_id'];

    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class, 'university_id');
    }

    public function faculty(): HasMany
    {
        return $this->hasMany(Faculty::class, 'department_id');
    }

    /** Class diagram: Department.getFaculty() */
    public function getFaculty()
    {
        return $this->faculty()->orderBy('full_name')->get();
    }
}

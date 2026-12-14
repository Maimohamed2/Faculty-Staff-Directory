<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class University extends Model
{
    protected $table = 'university';
    protected $primaryKey = 'university_id';
    public $timestamps = false;
    protected $fillable = ['name', 'city', 'website'];

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class, 'university_id');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'university_id');
    }

    /** Class diagram: University.getDepartments() */
    public function getDepartments()
    {
        return $this->departments()->orderBy('name')->get();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    // 1. Specify the exact table name
    protected $table = 'courses';

    // 2. Specify the primary key
    protected $primaryKey = 'id';

    // 3. Disable timestamps
    public $timestamps = false;

    // 4. Fields allowed to be mass-assigned
    protected $fillable = [
        'department_id',
        'name',
    ];

    // 5. Protected fields
    protected $guarded = [
        'id',
    ];

    /**
     * Relationship: A Course belongs to a Department
     */
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * Relationship: A Course has many Batches
     */
    public function batches()
    {
        return $this->hasMany(Batch::class, 'course_id');
    }
}
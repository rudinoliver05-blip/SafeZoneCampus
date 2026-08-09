<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Batch extends Model
{
    // 1. Specify the exact table name
    protected $table = 'batches';

    // 2. Specify the primary key
    protected $primaryKey = 'id';

    // 3. Disable timestamps
    public $timestamps = false;

    // 4. Fields allowed to be mass-assigned
    protected $fillable = [
        'course_id',
        'start_year',
        'end_year',
    ];

    // 5. Protected fields
    protected $guarded = [
        'id',
    ];

    /**
     * Relationship: A Batch belongs to a Course
     */
    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * Relationship: A Batch has many Students
     */
    public function students()
    {
        return $this->hasMany(Student::class, 'batch_id');
    }
}
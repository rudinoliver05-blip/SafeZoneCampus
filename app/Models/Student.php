<?php

namespace App\Models;

// 1. Remove standard Model import and use Authenticatable instead
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// 2. Extend Authenticatable instead of Model
class Student extends Authenticatable
{
    use Notifiable;

    // 1. Specify the exact table name
    protected $table = 'students';

    // 2. Specify the primary key
    protected $primaryKey = 'id';

    // 3. Disable timestamps (since you don't have created_at/updated_at)
    public $timestamps = false;

    // 4. Fields allowed to be mass-assigned
    protected $fillable = [
        'batch_id',
        'enrollment_no',
        'full_name',
        'email',
        'password', // Ensure password is here!
    ];

    // 5. Protected fields
    protected $guarded = [
        'id',
    ];

    // 6. Hide password from array/JSON outputs for security
    protected $hidden = [
        'password',
    ];

    /**
     * Relationship: A Student belongs to a Batch
     */
    public function batch()
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }

    /**
     * Relationship: A Student is mentored by many Teachers
     */
    public function mentors()
    {
        return $this->belongsToMany(Teacher::class, 'mentorships', 'student_id', 'teacher_id')
                    ->withPivot('id', 'assigned_date'); 
    }
}
<?php

namespace App\Models;

// 1. Swap 'Model' for 'Authenticatable'
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// 2. Extend Authenticatable
class Teacher extends Authenticatable
{
    use Notifiable; // Add this trait for password resets and email notifications later

    // 1. Specify the exact table name
    protected $table = 'teachers';

    // 2. Specify the primary key
    protected $primaryKey = 'id';

    // 3. Disable timestamps
    public $timestamps = false;

    // 4. Fields allowed to be mass-assigned
    protected $fillable = [
        'department_id',
        'full_name',
        'email',
        'password',
        'is_mentor',
    ];

    // 5. Protected fields
    protected $guarded = [
        'id',
    ];

    // 6. Security: Hide the password field from arrays/JSON
    protected $hidden = [
        'password',
    ];

    /**
     * Relationship: A Teacher belongs to a Department
     */
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * Relationship: A Teacher mentors many Students (Many-to-Many via 'mentorships' table)
     */
    public function mentoredStudents()
    {
        return $this->belongsToMany(Student::class, 'mentorships', 'teacher_id', 'student_id')
                    ->withPivot('id', 'assigned_date'); // Allows you to access the extra columns in the junction table
    }
}
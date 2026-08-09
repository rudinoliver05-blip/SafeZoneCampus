<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    // 1. Specify the exact table name
    protected $table = 'departments';

    // 2. Specify the primary key (default is 'id', but good to be explicit)
    protected $primaryKey = 'id';

    // 3. Disable timestamps (since we didn't add created_at/updated_at to this table)
    public $timestamps = false;

    // 4. Fields that are allowed to be mass-assigned
    protected $fillable = [
        'name',
    ];

    // 5. Fields that are NOT allowed to be mass-assigned (protecting the ID)
    protected $guarded = [
        'id',
    ];

    /**
     * Relationship: A Department has many Courses
     */
    public function courses()
    {
        return $this->hasMany(Course::class);
    }

    /**
     * Relationship: A Department has many Teachers
     */
    public function teachers()
    {
        return $this->hasMany(Teacher::class);
    }
}
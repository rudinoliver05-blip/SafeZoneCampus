<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CounselingRequest extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'counseling_requests';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'student_id',
        'psychologist_id',
        'slot_id',
        'request_type',
        'is_anonymous',
        'anonymous_alias',
        'tracking_code',
        'callback_phone',
        'status',
        'admin_notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_anonymous' => 'boolean',
    ];

    /**
     * Get the student associated with the request (if not anonymous).
     */
    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * Get the psychologist assigned to the request.
     */
    public function psychologist()
    {
        return $this->belongsTo(Psychologist::class, 'psychologist_id');
    }

    /**
     * Get the time slot booked for this request (if applicable).
     */
    public function slot()
    {
        // Assuming you name your slot model CounselorSlot. 
        // Adjust the class name if you named it differently.
        return $this->belongsTo(CounselorSlot::class, 'slot_id');
    }
}
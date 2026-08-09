<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CounselorSlot extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'counselor_slots';

    /**
     * Disable the standard updated_at column since the schema doesn't have it.
     */
    const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'psychologist_id',
        'slot_date',
        'start_time',
        'end_time',
        'is_booked',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_booked' => 'boolean',
        'slot_date' => 'date',
    ];

    /**
     * Get the psychologist who created this slot.
     */
    public function psychologist()
    {
        return $this->belongsTo(Psychologist::class, 'psychologist_id');
    }

    /**
     * Get the counseling request associated with this slot (if it is booked).
     */
    public function counselingRequest()
    {
        return $this->hasOne(CounselingRequest::class, 'slot_id');
    }
}
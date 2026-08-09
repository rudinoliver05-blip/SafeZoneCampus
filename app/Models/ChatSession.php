<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatSession extends Model
{
    // 1. Specify the table name
    protected $table = 'chat_sessions';

    // 2. Allow mass assignment for these fields
    protected $fillable = [
        'student_id',
        'anonymous_token',
        'teacher_id',
        'is_anonymous',
        'anonymous_alias',
    ];

    /**
     * Relationship: A chat session has many messages
     */
    public function messages()
    {
        return $this->hasMany(ChatMessage::class, 'chat_session_id');
    }

    /**
     * Relationship: A chat session belongs to a Student 
     * (Returns null if it's an anonymous chat)
     */
    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * Relationship: A chat session belongs to a Teacher (Mentor)
     */
    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }
}
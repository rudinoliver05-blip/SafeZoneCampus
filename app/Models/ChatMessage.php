<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    // 1. Specify the table name
    protected $table = 'chat_messages';

    // 2. Disable updated_at (we only track when a message was created)
    public const UPDATED_AT = null;

    // 3. Allow mass assignment for these fields
    protected $fillable = [
        'chat_session_id',
        'sender_type',
        'sender_id',
        'message',
        'is_read',
    ];

    // 4. 🔒 ENCRYPTION & TYPE CASTING 🔒
    protected $casts = [
        'message' => 'encrypted', // Tells Laravel to auto-encrypt/decrypt this field
        'is_read' => 'boolean',
    ];

    /**
     * Relationship: A message belongs to a specific Chat Session
     */
    public function session()
    {
        return $this->belongsTo(ChatSession::class, 'chat_session_id');
    }
}
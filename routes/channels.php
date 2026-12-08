<?php

use App\Models\SosAlert;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('sos.{alertId}', function ($user, int $alertId) {
    // Allow any authenticated admin
    if ($user->getTable() === 'admins') {
        return true;
    }

    // Allow only the student who triggered this SOS
    return SosAlert::whereKey($alertId)
        ->where('student_id', $user->id)
        ->exists();
}, ['guards' => ['admin', 'student', 'web']]);
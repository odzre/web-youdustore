<?php

use Illuminate\Support\Facades\Broadcast;

// ✅ Channel untuk user saldo realtime
Broadcast::channel('user.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

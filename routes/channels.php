<?php

use App\Models\Conversation;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Only the customer and provider in a conversation (and admins) may listen to it.
Broadcast::channel('conversation.{conversationId}', function ($user, $conversationId) {
    if ($user->role === 'admin') {
        return true;
    }

    return Conversation::where('id', $conversationId)
        ->where(function ($q) use ($user) {
            $q->where('customer_id', $user->id)->orWhere('provider_id', $user->id);
        })
        ->exists();
});

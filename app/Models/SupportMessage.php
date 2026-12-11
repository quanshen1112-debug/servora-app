<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of a customer-service chat. sender_role is "user" (the visitor) or "admin". */
class SupportMessage extends Model
{
    public const USER  = 'user';
    public const ADMIN = 'admin';

    protected $fillable = ['support_ticket_id', 'sender_role', 'sender_id', 'body'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'support_ticket_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /** Shape used by the chat widget and the admin chat page. */
    public function toChatArray(): array
    {
        return [
            'id'   => $this->id,
            'role' => $this->sender_role,
            'body' => $this->body,
            'time' => $this->created_at?->format('d M, H:i'),
        ];
    }
}

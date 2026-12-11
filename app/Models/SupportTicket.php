<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SupportTicket extends Model
{
    public const OPEN     = 'open';
    public const ANSWERED = 'answered';
    public const CLOSED   = 'closed';

    public const SUBJECTS = [
        'My account is suspended',
        'Payment or wallet problem',
        'Report a user or a scam',
        'Other',
    ];

    protected $fillable = [
        'code', 'user_id', 'name', 'email', 'subject', 'message',
        'status', 'reply', 'replied_by', 'replied_at', 'user_seen_at',
    ];

    protected function casts(): array
    {
        return ['replied_at' => 'datetime', 'user_seen_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The chat thread, oldest first. */
    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class)->orderBy('id');
    }

    /**
     * Tickets sent before the live chat existed have no messages yet:
     * turn their first message and reply into chat messages (runs once per ticket).
     */
    public function ensureThread(): void
    {
        if ($this->messages()->exists()) {
            return;
        }

        $first = new SupportMessage([
            'support_ticket_id' => $this->id,
            'sender_role'       => SupportMessage::USER,
            'sender_id'         => $this->user_id,
            'body'              => $this->message,
        ]);
        $first->created_at = $this->created_at;
        $first->updated_at = $this->created_at;
        $first->save();

        if ($this->reply) {
            $reply = new SupportMessage([
                'support_ticket_id' => $this->id,
                'sender_role'       => SupportMessage::ADMIN,
                'sender_id'         => $this->replied_by,
                'body'              => $this->reply,
            ]);
            $reply->created_at = $this->replied_at ?? $this->updated_at;
            $reply->updated_at = $reply->created_at;
            $reply->save();
        }
    }

    /** True while the visitor has the chat window open (it checks for replies every few seconds). */
    public function userIsOnline(): bool
    {
        return $this->user_seen_at !== null && $this->user_seen_at->gt(now()->subSeconds(25));
    }

    public function replier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    /** Unique reference code without look-alike characters (no 0/O, 1/I). */
    public static function makeCode(): string
    {
        do {
            $code = 'SV-' . strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 6));
        } while (self::where('code', $code)->exists());

        return $code;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::ANSWERED => 'Answered',
            self::CLOSED   => 'Closed',
            default        => 'Waiting for reply',
        };
    }

    public function statusClasses(): string
    {
        return match ($this->status) {
            self::ANSWERED => 'bg-emerald-100 text-emerald-800',
            self::CLOSED   => 'bg-slate-200 text-slate-600',
            default        => 'bg-amber-100 text-amber-800',
        };
    }
}

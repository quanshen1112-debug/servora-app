<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageFlag extends Model
{
    public const OPEN      = 'open';
    public const DISMISSED = 'dismissed';
    public const CONFIRMED = 'confirmed';

    protected $fillable = [
        'message_id', 'conversation_id', 'risk', 'reasons', 'source',
        'status', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reasons'     => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function riskClasses(): string
    {
        return $this->risk === 'high'
            ? 'bg-red-100 text-red-700'
            : 'bg-amber-100 text-amber-800';
    }

    public function sourceLabel(): string
    {
        return match ($this->source) {
            'both'  => 'Rules + AI',
            'ai'    => 'AI',
            default => 'Rules',
        };
    }

    public function statusClasses(): string
    {
        return match ($this->status) {
            self::CONFIRMED => 'bg-red-100 text-red-700',
            self::DISMISSED => 'bg-slate-200 text-slate-600',
            default         => 'bg-amber-100 text-amber-800',
        };
    }
}

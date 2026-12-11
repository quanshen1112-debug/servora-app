<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Withdrawal extends Model
{
    public const PENDING   = 'pending';
    public const APPROVED  = 'approved';
    public const REJECTED  = 'rejected';
    public const CANCELLED = 'cancelled';

    protected $fillable = [
        'user_id', 'amount', 'bank_name', 'account_holder', 'account_number',
        'status', 'admin_note', 'processed_by', 'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
            'processed_at'   => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * Move to a new status only if it is still in the expected one (single conditional UPDATE),
     * so a request can never be approved and rejected at the same time.
     */
    public function transitionFrom(string $from, string $to, array $extra = []): bool
    {
        return static::query()
            ->whereKey($this->getKey())
            ->where('status', $from)
            ->update(['status' => $to] + $extra) === 1;
    }

    /** Only the last 4 digits are ever displayed. */
    public function maskedAccount(): string
    {
        return '•••• ' . substr((string) $this->account_number, -4);
    }

    public function statusLabel(): string
    {
        return ucfirst($this->status);
    }

    public function statusClasses(): string
    {
        return match ($this->status) {
            self::PENDING  => 'bg-amber-100 text-amber-800',
            self::APPROVED => 'bg-emerald-100 text-emerald-800',
            self::REJECTED => 'bg-red-100 text-red-700',
            default        => 'bg-slate-200 text-slate-600',
        };
    }
}

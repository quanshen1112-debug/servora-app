<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    public const NEGOTIATING = 'negotiating';
    public const DEAL        = 'deal';
    public const COMPLETED   = 'completed';
    public const CANCELLED   = 'cancelled';

    // Demo escrow: Servora holds the customer's money until the job is confirmed.
    public const PAY_UNPAID   = 'unpaid';
    public const PAY_HELD     = 'held';
    public const PAY_RELEASED = 'released';
    public const PAY_REFUNDED = 'refunded';

    // Refund request: the customer gives a reason, an admin approves or rejects it.
    public const REFUND_REQUESTED = 'requested';
    public const REFUND_APPROVED  = 'approved';
    public const REFUND_REJECTED  = 'rejected';

    protected $fillable = [
        'customer_id', 'provider_id', 'skill_id', 'status',
        'proposed_price', 'proposed_time', 'proposed_by',
        'agreed_price', 'scheduled_at', 'completed_at',
        'payment_status', 'commission_amount', 'paid_at', 'released_at', 'refunded_at',
        'refund_status', 'refund_reason', 'refund_requested_at', 'refund_reviewed_by', 'refund_reviewed_at', 'refund_admin_note',
    ];

    protected function casts(): array
    {
        return [
            'proposed_time' => 'datetime',
            'scheduled_at'  => 'datetime',
            'completed_at'  => 'datetime',
            'paid_at'       => 'datetime',
            'released_at'   => 'datetime',
            'refunded_at'   => 'datetime',
            'refund_requested_at' => 'datetime',
            'refund_reviewed_at'  => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /** Photos and files the customer attached to a refund request as evidence. */
    public function refundAttachments(): HasMany
    {
        return $this->hasMany(RefundAttachment::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function refundReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refund_reviewed_by');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function involves(User $user): bool
    {
        return in_array($user->id, [$this->customer_id, $this->provider_id], true);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::NEGOTIATING => 'Negotiating',
            self::DEAL        => 'Deal agreed',
            self::COMPLETED   => 'Completed',
            self::CANCELLED   => 'Cancelled',
            default           => ucfirst($this->status),
        };
    }

    public function statusClasses(): string
    {
        return match ($this->status) {
            self::NEGOTIATING => 'bg-amber-100 text-amber-800',
            self::DEAL        => 'bg-sky-100 text-sky-800',
            self::COMPLETED   => 'bg-emerald-100 text-emerald-800',
            default           => 'bg-slate-200 text-slate-600',
        };
    }

    // ------------------------------------------------------------------
    // Demo payments (no real money). Each transition is one conditional
    // UPDATE, so double clicks or two browser tabs can never pay or
    // release the same job twice.
    // ------------------------------------------------------------------

    /** Servora's commission for a price, in whole RM. */
    public function commissionFor(int $price): int
    {
        return (int) round($price * (float) config('servora.commission_rate') / 100);
    }

    /** Commission actually charged (released jobs) or expected (held jobs). */
    public function effectiveCommission(): int
    {
        return $this->commission_amount !== null
            ? (int) $this->commission_amount
            : $this->commissionFor((int) $this->agreed_price);
    }

    /** What the provider receives after commission. */
    public function providerPayout(): int
    {
        return max(0, (int) $this->agreed_price - $this->effectiveCommission());
    }

    /** Customer pays: unpaid -> held. */
    public function markPaid(): bool
    {
        return static::query()
            ->whereKey($this->getKey())
            ->where('status', self::DEAL)
            ->where('payment_status', self::PAY_UNPAID)
            ->update([
                'payment_status' => self::PAY_HELD,
                'paid_at'        => now(),
            ]) === 1;
    }

    /** Customer confirms the job: held -> released, and the job becomes completed. */
    public function release(): bool
    {
        return static::query()
            ->whereKey($this->getKey())
            ->where('status', self::DEAL)
            ->where('payment_status', self::PAY_HELD)
            ->where(fn ($q) => $q->whereNull('refund_status')->orWhere('refund_status', '!=', self::REFUND_REQUESTED))
            ->update([
                'status'            => self::COMPLETED,
                'completed_at'      => now(),
                'payment_status'    => self::PAY_RELEASED,
                'commission_amount' => $this->commissionFor((int) $this->agreed_price),
                'released_at'       => now(),
            ]) === 1;
    }

    /** Cancel before completion: held -> refunded, and the job is cancelled. */
    public function refund(): bool
    {
        $done = static::query()
            ->whereKey($this->getKey())
            ->where('status', self::DEAL)
            ->where('payment_status', self::PAY_HELD)
            ->update([
                'status'         => self::CANCELLED,
                'payment_status' => self::PAY_REFUNDED,
                'refunded_at'    => now(),
            ]) === 1;

        // A pending refund request is settled too (the provider cancelled, so the customer is refunded).
        if ($done) {
            static::query()
                ->whereKey($this->getKey())
                ->where('refund_status', self::REFUND_REQUESTED)
                ->update([
                    'refund_status'     => self::REFUND_APPROVED,
                    'refund_reviewed_at' => now(),
                    'refund_admin_note' => 'Refunded automatically because the provider cancelled the job.',
                ]);
        }

        return $done;
    }

    /** Customer asks for the held money back, with a reason. Allowed once, or again after a rejection. */
    public function requestRefund(string $reason): bool
    {
        return static::query()
            ->whereKey($this->getKey())
            ->where('status', self::DEAL)
            ->where('payment_status', self::PAY_HELD)
            ->where(fn ($q) => $q->whereNull('refund_status')->orWhere('refund_status', self::REFUND_REJECTED))
            ->update([
                'refund_status'       => self::REFUND_REQUESTED,
                'refund_reason'       => mb_substr($reason, 0, 500),
                'refund_requested_at' => now(),
                'refund_reviewed_by'  => null,
                'refund_reviewed_at'  => null,
                'refund_admin_note'   => null,
            ]) === 1;
    }

    /** Admin approves the request: held -> refunded and the job is cancelled. */
    public function approveRefund(int $adminId, ?string $note = null): bool
    {
        return static::query()
            ->whereKey($this->getKey())
            ->where('status', self::DEAL)
            ->where('payment_status', self::PAY_HELD)
            ->where('refund_status', self::REFUND_REQUESTED)
            ->update([
                'status'             => self::CANCELLED,
                'payment_status'     => self::PAY_REFUNDED,
                'refunded_at'        => now(),
                'refund_status'      => self::REFUND_APPROVED,
                'refund_reviewed_by' => $adminId,
                'refund_reviewed_at' => now(),
                'refund_admin_note'  => $note !== null ? mb_substr($note, 0, 500) : null,
            ]) === 1;
    }

    /** Admin rejects the request: the money stays held and the job continues. */
    public function rejectRefund(int $adminId, string $note): bool
    {
        return static::query()
            ->whereKey($this->getKey())
            ->where('payment_status', self::PAY_HELD)
            ->where('refund_status', self::REFUND_REQUESTED)
            ->update([
                'refund_status'      => self::REFUND_REJECTED,
                'refund_reviewed_by' => $adminId,
                'refund_reviewed_at' => now(),
                'refund_admin_note'  => mb_substr($note, 0, 500),
            ]) === 1;
    }

    public function hasPendingRefund(): bool
    {
        return $this->payment_status === self::PAY_HELD && $this->refund_status === self::REFUND_REQUESTED;
    }

    public function paymentLabel(): string
    {
        return match ($this->payment_status) {
            self::PAY_HELD     => 'Held by Servora',
            self::PAY_RELEASED => 'Released',
            self::PAY_REFUNDED => 'Refunded',
            default            => 'Unpaid',
        };
    }

    public function paymentClasses(): string
    {
        return match ($this->payment_status) {
            self::PAY_HELD     => 'bg-amber-100 text-amber-800',
            self::PAY_RELEASED => 'bg-emerald-100 text-emerald-800',
            self::PAY_REFUNDED => 'bg-violet-100 text-violet-800',
            default            => 'bg-slate-200 text-slate-600',
        };
    }
}

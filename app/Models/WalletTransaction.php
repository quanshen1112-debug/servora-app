<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletTransaction extends Model
{
    public const TOPUP             = 'topup';
    public const PAYMENT           = 'payment';
    public const REFUND            = 'refund';
    public const EARNING           = 'earning';
    public const WITHDRAWAL        = 'withdrawal';
    public const WITHDRAWAL_REFUND = 'withdrawal_refund';

    protected $fillable = [
        'user_id', 'type', 'amount', 'balance_after',
        'conversation_id', 'withdrawal_id', 'description',
    ];

    protected function casts(): array
    {
        return [
            'amount'        => 'integer',
            'balance_after' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function withdrawal(): BelongsTo
    {
        return $this->belongsTo(Withdrawal::class);
    }

    public function isCredit(): bool
    {
        return $this->amount > 0;
    }

    public function label(): string
    {
        return match ($this->type) {
            self::TOPUP             => 'Top up',
            self::PAYMENT           => 'Job payment',
            self::REFUND            => 'Refund',
            self::EARNING           => 'Job earning',
            self::WITHDRAWAL        => 'Withdrawal',
            self::WITHDRAWAL_REFUND => 'Withdrawal returned',
            default                 => ucfirst($this->type),
        };
    }
}

<?php

namespace App\Models;

use App\Services\Uploads;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A wallet top up paid by e-wallet QR transfer, waiting for (or finished with) admin confirmation. */
class TopupRequest extends Model
{
    public const PENDING  = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';

    protected $fillable = [
        'user_id', 'amount', 'method', 'proof_path', 'proof_name',
        'status', 'admin_note', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Move to a new status only if it is still in the expected one, so it can never be approved twice. */
    public function transitionFrom(string $from, string $to, array $extra = []): bool
    {
        return static::query()
            ->whereKey($this->getKey())
            ->where('status', $from)
            ->update(['status' => $to] + $extra) === 1;
    }

    public function isImage(): bool
    {
        return Uploads::isImage($this->proof_path);
    }

    public function proofUrl(): string
    {
        return route('attachments.topup', $this->id);
    }

    public function methodLabel(): string
    {
        return $this->method === 'fpx' ? 'Bank transfer (DuitNow)' : 'E-wallet (QR code)';
    }

    public function statusLabel(): string
    {
        return $this->status === self::PENDING ? 'Waiting for admin' : ucfirst($this->status);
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

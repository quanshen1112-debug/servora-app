<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // wallet_balance is deliberately NOT fillable: it can only change through App\Services\Wallet.
    protected $fillable = [
        'name', 'email', 'password', 'role', 'phone', 'state', 'is_active', 'suspension_reason',
        'bank_name', 'bank_account_name', 'bank_account_number',
    ];

    protected $hidden = [
        'password', 'remember_token', 'bank_account_number',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at'   => 'datetime',
            'password'            => 'hashed',
            'is_active'           => 'boolean',
            'wallet_balance'      => 'integer',
            'bank_account_number' => 'encrypted',
        ];
    }

    public function providerProfile(): HasOne
    {
        return $this->hasOne(ProviderProfile::class);
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isProvider(): bool
    {
        return $this->role === 'provider';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function hasBankDetails(): bool
    {
        return $this->bank_name && $this->bank_account_name && $this->bank_account_number;
    }

    /** Only the last 4 digits are shown anywhere in the app. */
    public function maskedBankAccount(): string
    {
        return '•••• ' . substr((string) $this->bank_account_number, -4);
    }
}

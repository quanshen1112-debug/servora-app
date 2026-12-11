<?php

namespace App\Services;

use App\Models\User;
use App\Models\WalletTransaction;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * Demo wallet. Every money movement is a single database transaction that locks the
 * user's row, changes the balance and writes a ledger line. A balance can never go
 * negative, and two browser tabs can never spend the same money twice.
 */
class Wallet
{
    /** Add money. Returns the ledger line. */
    public static function credit(
        int $userId,
        int $amount,
        string $type,
        string $description,
        ?int $conversationId = null,
        ?int $withdrawalId = null,
        ?DateTimeInterface $at = null
    ): WalletTransaction {
        self::assertPositive($amount);

        return DB::transaction(function () use ($userId, $amount, $type, $description, $conversationId, $withdrawalId, $at) {
            $balance = (int) User::whereKey($userId)->lockForUpdate()->value('wallet_balance');
            $new     = $balance + $amount;

            User::whereKey($userId)->update(['wallet_balance' => $new]);

            return self::record($userId, $type, $amount, $new, $description, $conversationId, $withdrawalId, $at);
        });
    }

    /** Take money out. Returns the ledger line, or null if the balance is too low. */
    public static function debit(
        int $userId,
        int $amount,
        string $type,
        string $description,
        ?int $conversationId = null,
        ?int $withdrawalId = null,
        ?DateTimeInterface $at = null
    ): ?WalletTransaction {
        self::assertPositive($amount);

        return DB::transaction(function () use ($userId, $amount, $type, $description, $conversationId, $withdrawalId, $at) {
            $balance = (int) User::whereKey($userId)->lockForUpdate()->value('wallet_balance');

            if ($balance < $amount) {
                return null;
            }

            $new = $balance - $amount;

            User::whereKey($userId)->update(['wallet_balance' => $new]);

            return self::record($userId, $type, -$amount, $new, $description, $conversationId, $withdrawalId, $at);
        });
    }

    private static function record(
        int $userId,
        string $type,
        int $signedAmount,
        int $balanceAfter,
        string $description,
        ?int $conversationId,
        ?int $withdrawalId,
        ?DateTimeInterface $at
    ): WalletTransaction {
        $transaction = new WalletTransaction([
            'user_id'         => $userId,
            'type'            => $type,
            'amount'          => $signedAmount,
            'balance_after'   => $balanceAfter,
            'conversation_id' => $conversationId,
            'withdrawal_id'   => $withdrawalId,
            'description'     => mb_substr($description, 0, 250),
        ]);

        if ($at) {
            $transaction->created_at = $at;
            $transaction->updated_at = $at;
        }

        $transaction->save();

        return $transaction;
    }

    private static function assertPositive(int $amount): void
    {
        if ($amount < 1) {
            throw new \InvalidArgumentException('Wallet amounts must be at least RM 1.');
        }
    }
}

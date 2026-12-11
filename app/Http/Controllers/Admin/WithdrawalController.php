<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;
use App\Services\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin reviews withdrawal requests. Approve = the bank transfer is done.
 * Reject = the money goes back into the user's wallet.
 */
class WithdrawalController extends Controller
{
    public function index(Request $request)
    {
        $query = Withdrawal::with(['user', 'processor'])->latest('id');

        $filter = $request->input('filter');
        if (in_array($filter, [Withdrawal::PENDING, Withdrawal::APPROVED, Withdrawal::REJECTED, Withdrawal::CANCELLED], true)) {
            $query->where('status', $filter);
        }

        $totals = [
            'pending_count'  => Withdrawal::where('status', Withdrawal::PENDING)->count(),
            'pending_amount' => (int) Withdrawal::where('status', Withdrawal::PENDING)->sum('amount'),
            'approved'       => (int) Withdrawal::where('status', Withdrawal::APPROVED)->sum('amount'),
            'rejected'       => (int) Withdrawal::where('status', Withdrawal::REJECTED)->sum('amount'),
        ];

        return view('admin.withdrawals', [
            'withdrawals' => $query->paginate(15)->withQueryString(),
            'totals'      => $totals,
        ]);
    }

    public function approve(Request $request, Withdrawal $withdrawal)
    {
        $ok = $withdrawal->transitionFrom(Withdrawal::PENDING, Withdrawal::APPROVED, [
            'processed_by' => $request->user()->id,
            'processed_at' => now(),
        ]);

        abort_unless($ok, 422, 'This withdrawal was already processed.');

        return back()->with('status', "RM {$withdrawal->amount} approved for {$withdrawal->user->name}. (No real bank transfer happens.)");
    }

    public function reject(Request $request, Withdrawal $withdrawal)
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:255']]);

        $ok = DB::transaction(function () use ($request, $withdrawal, $data) {
            $moved = $withdrawal->transitionFrom(Withdrawal::PENDING, Withdrawal::REJECTED, [
                'processed_by' => $request->user()->id,
                'processed_at' => now(),
                'admin_note'   => $data['note'] ?? null,
            ]);

            if (! $moved) {
                return false;
            }

            Wallet::credit(
                $withdrawal->user_id,
                (int) $withdrawal->amount,
                WalletTransaction::WITHDRAWAL_REFUND,
                'Withdrawal rejected: money returned to your wallet',
                null,
                $withdrawal->id
            );

            return true;
        });

        abort_unless($ok, 422, 'This withdrawal was already processed.');

        return back()->with('status', "Withdrawal rejected. RM {$withdrawal->amount} was returned to {$withdrawal->user->name}'s wallet.");
    }
}

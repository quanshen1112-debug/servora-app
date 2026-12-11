<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TopupRequest;
use App\Models\WalletTransaction;
use App\Services\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin checks e-wallet top ups. The user scanned the QR code and uploaded the payment proof.
 * Approve = the amount is added to the user's wallet. Reject = nothing is added.
 */
class TopupController extends Controller
{
    public function index(Request $request)
    {
        $query = TopupRequest::with(['user', 'reviewer'])->latest('id');

        $filter = $request->input('filter');
        if (in_array($filter, [TopupRequest::PENDING, TopupRequest::APPROVED, TopupRequest::REJECTED], true)) {
            $query->where('status', $filter);
        }

        $totals = [
            'pending_count'  => TopupRequest::where('status', TopupRequest::PENDING)->count(),
            'pending_amount' => (int) TopupRequest::where('status', TopupRequest::PENDING)->sum('amount'),
            'approved'       => (int) TopupRequest::where('status', TopupRequest::APPROVED)->sum('amount'),
            'rejected'       => (int) TopupRequest::where('status', TopupRequest::REJECTED)->sum('amount'),
        ];

        return view('admin.topups', [
            'topups' => $query->paginate(15)->withQueryString(),
            'totals' => $totals,
        ]);
    }

    public function approve(Request $request, TopupRequest $topup)
    {
        $ok = DB::transaction(function () use ($request, $topup) {
            $moved = $topup->transitionFrom(TopupRequest::PENDING, TopupRequest::APPROVED, [
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            if (! $moved) {
                return false;
            }

            Wallet::credit(
                $topup->user_id,
                (int) $topup->amount,
                WalletTransaction::TOPUP,
                'Top up via ' . $topup->methodLabel() . ', confirmed by admin'
            );

            return true;
        });

        abort_unless($ok, 422, 'This top up was already reviewed.');

        return back()->with('status', "RM {$topup->amount} was added to {$topup->user->name}'s wallet.");
    }

    public function reject(Request $request, TopupRequest $topup)
    {
        $data = $request->validate(
            ['note' => ['required', 'string', 'min:5', 'max:255']],
            ['note.required' => 'Please write why the top up is rejected.', 'note.min' => 'Please write a little more (at least 5 characters).']
        );

        $ok = $topup->transitionFrom(TopupRequest::PENDING, TopupRequest::REJECTED, [
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'admin_note'  => $data['note'],
        ]);

        abort_unless($ok, 422, 'This top up was already reviewed.');

        return back()->with('status', "Top up rejected. Nothing was added to {$topup->user->name}'s wallet.");
    }
}

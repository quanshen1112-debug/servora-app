<?php

namespace App\Http\Controllers;

use App\Models\TopupRequest;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;
use App\Services\Uploads;
use App\Services\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Servora wallet for customers and providers (no real money moves).
 * Top up, save bank details, withdraw (admin approves) and see the history.
 */
class WalletController extends Controller
{
    private const METHODS = [
        'fpx'     => 'Bank transfer (DuitNow)',
        'card'    => 'Credit / debit card',
        'ewallet' => 'E-wallet',
    ];

    /** These methods are paid outside Servora, so an admin confirms them before the wallet is credited. */
    private const MANUAL_METHODS = ['fpx', 'ewallet'];

    public function index(Request $request)
    {
        $user = $request->user();
        $need = (int) $request->query('need', 0);

        return view('wallet.index', [
            'user'         => $user,
            'transactions' => WalletTransaction::where('user_id', $user->id)->latest('id')->paginate(10),
            'withdrawals'  => Withdrawal::where('user_id', $user->id)->latest('id')->limit(10)->get(),
            'topups'       => TopupRequest::where('user_id', $user->id)->latest('id')->limit(10)->get(),
            'prefill'      => $need > 0 ? max($need, (int) config('servora.wallet.min_topup')) : null,
            'banks'        => config('servora.banks'),
            'methods'      => self::METHODS,
        ]);
    }

    public function topup(Request $request)
    {
        $min = (int) config('servora.wallet.min_topup');
        $max = (int) config('servora.wallet.max_topup');

        $data = $request->validate(
            [
                'amount' => ['required', 'integer', "between:{$min},{$max}"],
                'method' => ['required', Rule::in(array_keys(self::METHODS))],
                'proof'  => [Rule::requiredIf(fn () => in_array($request->input('method'), self::MANUAL_METHODS, true)), 'nullable', ...Uploads::rules()],
            ],
            ['proof.required' => 'Please upload a screenshot of your payment so an admin can confirm it.'] + Uploads::messages('proof')
        );

        // Bank transfer / e-wallet: the money is transferred outside Servora, so an admin confirms it before the wallet is credited.
        if (in_array($data['method'], self::MANUAL_METHODS, true)) {
            $pending = TopupRequest::where('user_id', $request->user()->id)->where('status', TopupRequest::PENDING)->count();
            if ($pending >= 3) {
                return back()->withInput()->withErrors(['amount' => 'You already have 3 top ups waiting for admin. Please wait for them to be confirmed.']);
            }

            [$path, $name] = Uploads::store($request->file('proof'), 'topups/' . $request->user()->id);

            TopupRequest::create([
                'user_id'    => $request->user()->id,
                'amount'     => (int) $data['amount'],
                'method'     => $data['method'],
                'proof_path' => $path,
                'proof_name' => $name,
                'status'     => TopupRequest::PENDING,
            ]);

            return redirect()->route('wallet.index')
                ->with('status', "Top up request of RM {$data['amount']} sent. An admin will check your transfer and add the money to your wallet.");
        }

        Wallet::credit(
            $request->user()->id,
            (int) $data['amount'],
            WalletTransaction::TOPUP,
            'Top up via ' . self::METHODS[$data['method']] . ''
        );

        return redirect()->route('wallet.index')
            ->with('status', "RM {$data['amount']} was added to your wallet (no real money).");
    }

    public function saveBank(Request $request)
    {
        $data = $request->validate([
            'bank_name'           => ['required', Rule::in(config('servora.banks'))],
            'bank_account_name'   => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'regex:/^\d{6,20}$/'],
        ], [
            'bank_account_number.regex' => 'The account number must be 6 to 20 digits, numbers only.',
        ]);

        $request->user()->update($data);

        return redirect()->route('wallet.index')->with('status', 'Bank details saved.');
    }

    /**
     * The amount leaves the wallet immediately and waits for admin approval.
     * If the admin rejects it (or the user cancels), the money returns to the wallet.
     */
    public function withdraw(Request $request)
    {
        $user = $request->user();

        if (! $user->hasBankDetails()) {
            return back()->withErrors(['withdraw_amount' => 'Please save your bank details first.']);
        }

        $min = (int) config('servora.wallet.min_withdraw');
        $data = $request->validate([
            'withdraw_amount' => ['required', 'integer', "min:{$min}"],
        ]);

        try {
            DB::transaction(function () use ($user, $data) {
                $withdrawal = Withdrawal::create([
                    'user_id'        => $user->id,
                    'amount'         => (int) $data['withdraw_amount'],
                    'bank_name'      => $user->bank_name,
                    'account_holder' => $user->bank_account_name,
                    'account_number' => $user->bank_account_number,
                    'status'         => Withdrawal::PENDING,
                ]);

                $debit = Wallet::debit(
                    $user->id,
                    (int) $data['withdraw_amount'],
                    WalletTransaction::WITHDRAWAL,
                    "Withdrawal to {$withdrawal->bank_name} {$withdrawal->maskedAccount()}",
                    null,
                    $withdrawal->id
                );

                if (! $debit) {
                    throw new \DomainException('insufficient');
                }
            });
        } catch (\DomainException $e) {
            return back()
                ->withErrors(['withdraw_amount' => 'Your wallet balance is not enough for this withdrawal.'])
                ->withInput();
        }

        return redirect()->route('wallet.index')
            ->with('status', "Withdrawal of RM {$data['withdraw_amount']} requested. An admin will review it shortly.");
    }

    public function cancelWithdrawal(Request $request, Withdrawal $withdrawal)
    {
        abort_unless($withdrawal->user_id === $request->user()->id, 403);

        $done = DB::transaction(function () use ($withdrawal) {
            if (! $withdrawal->transitionFrom(Withdrawal::PENDING, Withdrawal::CANCELLED, ['processed_at' => now()])) {
                return false;
            }

            Wallet::credit(
                $withdrawal->user_id,
                (int) $withdrawal->amount,
                WalletTransaction::WITHDRAWAL_REFUND,
                'Withdrawal cancelled: money returned to your wallet',
                null,
                $withdrawal->id
            );

            return true;
        });

        return back()->with('status', $done
            ? 'Withdrawal cancelled. The money is back in your wallet.'
            : 'This withdrawal was already processed.');
    }
}

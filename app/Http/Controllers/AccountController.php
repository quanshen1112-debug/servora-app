<?php

namespace App\Http\Controllers;

use App\Mail\VerifyEmailCodeMail;
use App\Models\Conversation;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/**
 * "My account" for customers: edit name, phone and state, or permanently delete the account.
 * The email can be changed too, but only after a 6-digit code sent to the NEW address is typed in.
 */
class AccountController extends Controller
{
    private const PENDING = 'pending_email_change';
    private const CODE_MINUTES = 10;
    private const MAX_ATTEMPTS = 5;
    private const RESEND_SECONDS = 60;

    public function edit(Request $request)
    {
        $user = $request->user();

        return view('account.edit', [
            'user'     => $user,
            'blockers' => $this->deleteBlockers($user),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name'  => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s\-]{6,28}$/'],
            'state' => ['required', Rule::in(config('servora.states'))],
        ], [
            'phone.regex' => 'Enter a valid phone number, for example 012-345 6789 or +6012 345 6789.',
        ]);

        $request->user()->update($data);

        return redirect()->route('account.edit')->with('status', 'Your profile was updated.');
    }

    /** Step 1 of changing the email: check the password, send a code to the NEW address. */
    public function requestEmailChange(Request $request)
    {
        $user = $request->user();

        $data = $request->validateWithBag('email', [
            'new_email' => ['required', 'email:rfc', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password'  => ['required', 'string'],
        ], [
            'new_email.unique' => 'This email is already used by another account.',
        ]);

        if (! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Your password is not correct.'], 'email');
        }

        $new = strtolower(trim($data['new_email']));

        if ($new === strtolower($user->email)) {
            return back()->withErrors(['new_email' => 'That is already your email.'], 'email');
        }

        $request->session()->put(self::PENDING, ['user_id' => $user->id, 'email' => $new]);

        if (! $this->sendCode($request, $user->name)) {
            $request->session()->forget(self::PENDING);

            return back()->withErrors(['new_email' => 'We could not send the email. Check the address and try again in a moment.'], 'email');
        }

        return redirect()->route('account.email.verify');
    }

    public function showEmailVerify(Request $request)
    {
        $pending = $this->pending($request);

        if (! $pending) {
            return redirect()->route('account.edit');
        }

        return view('account.verify-email', [
            'email'    => $pending['email'],
            'cooldown' => max(0, self::RESEND_SECONDS - (time() - ($pending['sent_at'] ?? 0))),
        ]);
    }

    /** Step 2: the code is right, so the new email replaces the old one. */
    public function verifyEmailChange(Request $request)
    {
        $pending = $this->pending($request);

        if (! $pending) {
            return redirect()->route('account.edit')->with('warning', 'Your email change expired. Please start again.');
        }

        $input = $request->validate(['code' => ['required', 'digits:6']]);

        if (time() > ($pending['expires_at'] ?? 0)) {
            return back()->withErrors(['code' => 'This code has expired. Press "Send a new code".']);
        }

        if (($pending['attempts'] ?? 0) >= self::MAX_ATTEMPTS) {
            $request->session()->forget(self::PENDING);

            return redirect()->route('account.edit')->with('warning', 'Too many wrong codes. Please start again.');
        }

        if (! hash_equals($pending['code_hash'] ?? '', $this->hashCode($input['code']))) {
            $pending['attempts'] = ($pending['attempts'] ?? 0) + 1;
            $request->session()->put(self::PENDING, $pending);
            $left = self::MAX_ATTEMPTS - $pending['attempts'];

            return back()->withErrors(['code' => "That code is not correct. {$left} attempt(s) left."]);
        }

        $user = $request->user();
        $old  = $user->email;

        if (User::where('email', $pending['email'])->where('id', '!=', $user->id)->exists()) {
            $request->session()->forget(self::PENDING);

            return redirect()->route('account.edit')->with('warning', 'That email was taken by another account. Please choose a different one.');
        }

        $user->forceFill(['email' => $pending['email'], 'email_verified_at' => now()])->save();
        $request->session()->forget(self::PENDING);

        // Tell the OLD address, so the real owner notices if someone else changed it.
        try {
            Mail::raw(
                "Hello {$user->name},\n\nThe email address of your Servora account was changed to {$pending['email']}.\n"
                . "If this was not you, contact Servora customer service straight away.",
                fn ($m) => $m->to($old)->subject('Your Servora email address was changed')
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('account.edit')->with('status', 'Your email was changed to ' . $pending['email'] . '. Use it the next time you log in.');
    }

    public function resendEmailCode(Request $request)
    {
        $pending = $this->pending($request);

        if (! $pending) {
            return redirect()->route('account.edit');
        }

        $wait = self::RESEND_SECONDS - (time() - ($pending['sent_at'] ?? 0));
        if ($wait > 0) {
            return back()->withErrors(['code' => "Please wait {$wait} seconds before asking for a new code."]);
        }

        if (! $this->sendCode($request, $request->user()->name)) {
            return back()->withErrors(['code' => 'We could not send the email. Please try again in a moment.']);
        }

        return back()->with('status', 'A new code was sent. The old code no longer works.');
    }

    public function cancelEmailChange(Request $request)
    {
        $request->session()->forget(self::PENDING);

        return redirect()->route('account.edit');
    }

    /** The pending change, only if it belongs to the logged-in user. */
    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get(self::PENDING);

        return ($pending && ($pending['user_id'] ?? null) === $request->user()->id) ? $pending : null;
    }

    private function sendCode(Request $request, string $name): bool
    {
        $pending = $request->session()->get(self::PENDING);
        $code    = (string) random_int(100000, 999999);

        try {
            Mail::to($pending['email'])->send(new VerifyEmailCodeMail($name, $code, self::CODE_MINUTES));
        } catch (\Throwable $e) {
            report($e);

            return false;
        }

        $pending['code_hash']  = $this->hashCode($code);
        $pending['expires_at'] = time() + self::CODE_MINUTES * 60;
        $pending['sent_at']    = time();
        $pending['attempts']   = 0;
        $request->session()->put(self::PENDING, $pending);

        return true;
    }

    private function hashCode(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    /** Permanently deletes the account after the password and the word DELETE are confirmed. */
    public function destroy(Request $request)
    {
        $request->validateWithBag('delete', [
            'password' => ['required', 'string'],
            'confirm'  => ['required', 'in:DELETE'],
        ], [
            'confirm.in'       => 'Type the word DELETE (capital letters) to confirm.',
            'confirm.required' => 'Type the word DELETE (capital letters) to confirm.',
        ]);

        $user = $request->user();

        if (! Hash::check($request->input('password'), $user->password)) {
            return back()->withErrors(['password' => 'Your password is not correct.'], 'delete');
        }

        $deleted = DB::transaction(function () use ($user) {
            // Lock the row, then check again, so a payment cannot slip in while we delete.
            $fresh = User::whereKey($user->id)->lockForUpdate()->first();

            if (! $fresh || $this->deleteBlockers($fresh)) {
                return false;
            }

            return (bool) $fresh->delete(); // chats, messages and reviews are removed by the database (cascade)
        });

        if (! $deleted) {
            return redirect()->route('account.edit')->with('warning', 'Your account cannot be deleted yet. See the list below.');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Your account was permanently deleted. Thank you for using Servora.');
    }

    /** Reasons the account cannot be deleted right now (empty list = it can be deleted). */
    private function deleteBlockers(User $user): array
    {
        $reasons = [];

        if ((int) $user->wallet_balance > 0) {
            $reasons[] = 'Your wallet still has RM ' . number_format($user->wallet_balance) . '. Withdraw it first on the Wallet page.';
        }

        if (Withdrawal::where('user_id', $user->id)->where('status', Withdrawal::PENDING)->exists()) {
            $reasons[] = 'You have a withdrawal waiting for admin approval. Wait until it is processed.';
        }

        $openDeals = Conversation::where('customer_id', $user->id)
            ->where(fn ($q) => $q->where('status', Conversation::DEAL)->orWhere('payment_status', Conversation::PAY_HELD))
            ->count();

        if ($openDeals > 0) {
            $reasons[] = "You have {$openDeals} job(s) in progress or with money held. Finish the job or get the refund decided first.";
        }

        return $reasons;
    }
}

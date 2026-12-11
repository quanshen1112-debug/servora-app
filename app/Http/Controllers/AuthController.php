<?php

namespace App\Http\Controllers;

use App\Mail\VerifyEmailCodeMail;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        $ok = Auth::attempt(
            ['email' => $data['email'], 'password' => $data['password'], 'is_active' => true],
            $request->boolean('remember')
        );

        if (! $ok) {
            // Correct password but suspended account: tell them and point to customer service.
            $user = User::where('email', $data['email'])->first();
            if ($user && ! $user->is_active && Hash::check($data['password'], $user->password)) {
                return back()
                    ->withErrors(['email' => 'Your account has been suspended. Please contact customer service to find out why.'])
                    ->with('suspended', true)
                    ->onlyInput('email');
            }

            return back()
                ->withErrors(['email' => 'Email or password is incorrect, or the account is suspended.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended($this->homeFor(Auth::user()));
    }

    public function showRegister(Request $request)
    {
        return view('auth.register', ['role' => $request->query('role', 'customer')]);
    }

    private const PENDING = 'pending_registration';
    private const CODE_MINUTES = 10;
    private const MAX_ATTEMPTS = 5;
    private const RESEND_SECONDS = 60;

    /** Step 1: check the form, email a 6-digit code. The account is NOT created yet. */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role'     => ['required', Rule::in(['customer', 'provider'])],
            'phone'    => ['required', 'string', 'max:30'],
            'state'    => ['required', Rule::in(config('servora.states'))],
        ]);

        unset($data['password_confirmation']);
        $data['email']    = strtolower(trim($data['email']));
        $data['password'] = Hash::make($data['password']); // never keep the plain password in the session

        $request->session()->put(self::PENDING, ['data' => $data]);

        if (! $this->sendCode($request)) {
            $request->session()->forget(self::PENDING);

            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'We could not send the verification email. Check the email address and try again in a moment.']);
        }

        return redirect()->route('register.verify');
    }

    public function showVerify(Request $request)
    {
        $pending = $request->session()->get(self::PENDING);

        if (! $pending) {
            return redirect()->route('register');
        }

        return view('auth.verify-email', [
            'email'    => $pending['data']['email'],
            'cooldown' => max(0, self::RESEND_SECONDS - (time() - ($pending['sent_at'] ?? 0))),
        ]);
    }

    /** Step 2: the user types the code; if it is right the account is created and logged in. */
    public function verify(Request $request)
    {
        $pending = $request->session()->get(self::PENDING);

        if (! $pending) {
            return redirect()->route('register')->withErrors(['email' => 'Your sign-up session expired. Please fill in the form again.']);
        }

        $input = $request->validate(['code' => ['required', 'digits:6']]);

        if (time() > ($pending['expires_at'] ?? 0)) {
            return back()->withErrors(['code' => 'This code has expired. Press "Send a new code".']);
        }

        if (($pending['attempts'] ?? 0) >= self::MAX_ATTEMPTS) {
            $request->session()->forget(self::PENDING);

            return redirect()->route('register')->withErrors(['email' => 'Too many wrong codes. Please sign up again.']);
        }

        if (! hash_equals($pending['code_hash'] ?? '', $this->hashCode($input['code']))) {
            $pending['attempts'] = ($pending['attempts'] ?? 0) + 1;
            $request->session()->put(self::PENDING, $pending);
            $left = self::MAX_ATTEMPTS - $pending['attempts'];

            return back()->withErrors(['code' => "That code is not correct. {$left} attempt(s) left."]);
        }

        $data = $pending['data'];

        // Someone may have taken this email while the user was typing the code.
        if (User::where('email', $data['email'])->exists()) {
            $request->session()->forget(self::PENDING);

            return redirect()->route('login')->withErrors(['email' => 'This email already has an account. Please log in.']);
        }

        $user = User::create($data); // password is already hashed (the model keeps a hash as it is)
        $user->forceFill(['email_verified_at' => now()])->save();

        if ($user->role === 'provider') {
            ProviderProfile::create([
                'user_id'   => $user->id,
                'state'     => $user->state,
                'work_days' => ['mon', 'tue', 'wed', 'thu', 'fri'],
                'work_from' => '09:00',
                'work_to'   => '18:00',
            ]);
        }

        $request->session()->forget(self::PENDING);
        Auth::login($user);
        $request->session()->regenerate();

        $message = $user->role === 'provider'
            ? 'Email verified. Welcome to Servora! Complete your profile and add your skills so customers can find you.'
            : 'Email verified. Welcome to Servora! Find a provider and start a chat.';

        return redirect($this->homeFor($user))->with('status', $message);
    }

    public function resendCode(Request $request)
    {
        $pending = $request->session()->get(self::PENDING);

        if (! $pending) {
            return redirect()->route('register');
        }

        $wait = self::RESEND_SECONDS - (time() - ($pending['sent_at'] ?? 0));
        if ($wait > 0) {
            return back()->withErrors(['code' => "Please wait {$wait} seconds before asking for a new code."]);
        }

        if (! $this->sendCode($request)) {
            return back()->withErrors(['code' => 'We could not send the email. Please try again in a moment.']);
        }

        return back()->with('status', 'A new code was sent. The old code no longer works.');
    }

    /** Wrong email? Start again. */
    public function cancelVerify(Request $request)
    {
        $request->session()->forget(self::PENDING);

        return redirect()->route('register');
    }

    private function sendCode(Request $request): bool
    {
        $pending = $request->session()->get(self::PENDING);
        $code    = (string) random_int(100000, 999999);

        try {
            Mail::to($pending['data']['email'])->send(new VerifyEmailCodeMail($pending['data']['name'], $code, self::CODE_MINUTES));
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

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function homeFor(User $user): string
    {
        return match ($user->role) {
            'admin'    => route('admin.dashboard'),
            'provider' => route('provider.dashboard'),
            default    => route('providers.index'),
        };
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Public customer service form. Works without logging in, so suspended users can ask why
 * their account was suspended. They read the reply with their email + reference code.
 */
class SupportController extends Controller
{
    public function create(Request $request)
    {
        return view('support.create', ['prefillEmail' => (string) $request->query('email', '')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:100'],
            'email'   => ['required', 'email', 'max:150'],
            'subject' => ['required', Rule::in(SupportTicket::SUBJECTS)],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $waiting = SupportTicket::where('email', $data['email'])->where('status', SupportTicket::OPEN)->count();
        if ($waiting >= 3) {
            return back()->withInput()->withErrors([
                'email' => 'You already have 3 messages waiting for a reply. Please wait for our team to answer.',
            ]);
        }

        $ticket = SupportTicket::create($data + [
            'code'    => SupportTicket::makeCode(),
            'user_id' => User::where('email', $data['email'])->value('id'),
        ]);

        return redirect()->route('support.sent')->with('ticket_code', $ticket->code);
    }

    public function sent(Request $request)
    {
        $code = $request->session()->get('ticket_code');

        if (! $code) {
            return redirect()->route('support.create');
        }

        return view('support.sent', ['code' => $code]);
    }

    public function trackForm()
    {
        return view('support.track', [
            'ticket'      => null,
            'prefillMail' => (string) request()->query('email', ''),
            'prefillCode' => (string) request()->query('code', ''),
        ]);
    }

    public function track(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code'  => ['required', 'string', 'max:20'],
        ]);

        $ticket = SupportTicket::where('code', strtoupper(trim($data['code'])))
            ->where('email', $data['email'])
            ->first();

        if (! $ticket) {
            return back()->withInput()->withErrors(['code' => 'We could not find a message with that email and reference code.']);
        }

        return view('support.track', ['ticket' => $ticket, 'prefillMail' => '', 'prefillCode' => '']);
    }
}

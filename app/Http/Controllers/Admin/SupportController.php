<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\SupportReplyMail;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/** Admin answers customer service chats. */
class SupportController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->input('filter', SupportTicket::OPEN);

        $query = SupportTicket::with('user')->latest('updated_at');

        if (in_array($filter, [SupportTicket::OPEN, SupportTicket::ANSWERED, SupportTicket::CLOSED], true)) {
            $query->where('status', $filter);
        } else {
            $filter = 'all';
        }

        $stats = [
            'open'     => SupportTicket::where('status', SupportTicket::OPEN)->count(),
            'answered' => SupportTicket::where('status', SupportTicket::ANSWERED)->count(),
            'closed'   => SupportTicket::where('status', SupportTicket::CLOSED)->count(),
        ];

        return view('admin.support.index', [
            'tickets' => $query->paginate(15)->withQueryString(),
            'stats'   => $stats,
            'filter'  => $filter,
        ]);
    }

    public function show(SupportTicket $ticket)
    {
        $ticket->ensureThread();
        $ticket->load(['user', 'replier', 'messages']);

        return view('admin.support.show', compact('ticket'));
    }

    /** JSON: messages newer than ?after=ID (the admin chat page polls this every 3 seconds). */
    public function messages(Request $request, SupportTicket $ticket)
    {
        $messages = $ticket->messages()
            ->where('id', '>', (int) $request->query('after', 0))
            ->get()
            ->map->toChatArray()
            ->values();

        return response()->json([
            'messages' => $messages,
            'status'   => $ticket->fresh()->status,
            'online'   => $ticket->fresh()->userIsOnline(),
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate(['reply' => ['required', 'string', 'min:2', 'max:2000']]);
        $text = trim($data['reply']);

        // Only open or answered chats can be replied to.
        $ok = SupportTicket::where('id', $ticket->id)
            ->where('status', '!=', SupportTicket::CLOSED)
            ->update([
                'reply'      => $text,
                'status'     => SupportTicket::ANSWERED,
                'replied_by' => $request->user()->id,
                'replied_at' => now(),
            ]) === 1;

        abort_unless($ok, 422, 'This chat is closed.');

        $ticket->ensureThread();

        $message = SupportMessage::create([
            'support_ticket_id' => $ticket->id,
            'sender_role'       => SupportMessage::ADMIN,
            'sender_id'         => $request->user()->id,
            'body'              => $text,
        ]);

        // Email the user so they hear back even when they have left the chat window.
        // Default: always. Set SERVORA_SUPPORT_EMAIL_ALWAYS=false to email only when the user is not online in the chat.
        $emailed = null; // null = not needed, true = sent, false = failed

        if ((bool) config('servora.support_email_always', true) || ! $ticket->fresh()->userIsOnline()) {
            try {
                Mail::to($ticket->email)->send(new SupportReplyMail($ticket, $text));
                $emailed = true;
            } catch (\Throwable $e) {
                report($e); // The reply is saved in the chat; only the email failed.
                $emailed = false;
            }
        }

        if ($request->expectsJson()) {
            return response()->json($message->toChatArray() + ['emailed' => $emailed, 'email' => $ticket->email]);
        }

        return redirect()->route('admin.support.show', $ticket)->with('status', $emailed === false ? 'Reply saved, but the email could not be sent. Check the mail settings in .env.' : 'Reply sent' . ($emailed ? ' and emailed to ' . $ticket->email . '.' : '.'));
    }

    public function close(SupportTicket $ticket)
    {
        SupportTicket::where('id', $ticket->id)->update(['status' => SupportTicket::CLOSED]);

        return redirect()->route('admin.support.index')->with('status', "Chat {$ticket->code} closed.");
    }
}

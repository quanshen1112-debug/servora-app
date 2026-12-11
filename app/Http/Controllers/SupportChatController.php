<?php

namespace App\Http\Controllers;

use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The small "Customer service" chat window shown on every page.
 * It works without logging in (suspended users cannot log in), so the visitor's chat is remembered
 * in the browser session. Each chat is a SupportTicket with a thread of SupportMessage rows.
 */
class SupportChatController extends Controller
{
    private const SESSION_KEY = 'support_ticket_id';

    /** Current chat state: whether a chat exists, who the visitor is and all messages. */
    public function state(Request $request): JsonResponse
    {
        $ticket = $this->ticket($request);
        $user   = $request->user();

        // A logged-in user who closed the tab can pick up their open chat again.
        if (! $ticket && $user) {
            $ticket = SupportTicket::where('user_id', $user->id)
                ->where('status', '!=', SupportTicket::CLOSED)
                ->latest('id')
                ->first();

            if ($ticket) {
                $request->session()->put(self::SESSION_KEY, $ticket->id);
            }
        }

        if ($ticket) {
            $ticket->ensureThread();
        }

        return response()->json([
            'logged_in' => (bool) $user,
            'name'      => $user?->name,
            'email'     => $user?->email,
            'subjects'  => SupportTicket::SUBJECTS,
            'ticket'    => $ticket ? ['code' => $ticket->code, 'status' => $ticket->status] : null,
            'messages'  => $ticket ? $ticket->messages->map->toChatArray()->values() : [],
        ]);
    }

    /** Starts a new chat with the first message. */
    public function start(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name'    => [$user ? 'nullable' : 'required', 'string', 'max:100'],
            'email'   => ['required', 'email:rfc', 'max:150'],
            'subject' => ['required', Rule::in(SupportTicket::SUBJECTS)],
            'message' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $name  = $user?->name  ?? $data['name'];
        $email = strtolower(trim($data['email']));

        $waiting = SupportTicket::where('email', $email)->where('status', SupportTicket::OPEN)->count();
        if ($waiting >= 3) {
            return response()->json(['message' => 'You already have 3 chats waiting for a reply. Please wait for our team to answer.'], 422);
        }

        $ticket = DB::transaction(function () use ($data, $name, $email, $user) {
            $ticket = SupportTicket::create([
                'code'         => SupportTicket::makeCode(),
                'user_id'      => $user?->id ?? User::where('email', $email)->value('id'),
                'name'         => $name,
                'email'        => $email,
                'subject'      => $data['subject'],
                'message'      => $data['message'],
                'user_seen_at' => now(),
            ]);

            SupportMessage::create([
                'support_ticket_id' => $ticket->id,
                'sender_role'       => SupportMessage::USER,
                'sender_id'         => $ticket->user_id,
                'body'              => $data['message'],
            ]);

            return $ticket;
        });

        $request->session()->put(self::SESSION_KEY, $ticket->id);

        return $this->state($request);
    }

    /** Messages newer than ?after=ID. Also tells the admin the visitor is online. */
    public function messages(Request $request): JsonResponse
    {
        $ticket = $this->ticket($request);

        if (! $ticket) {
            return response()->json(['ticket' => null, 'messages' => []]);
        }

        DB::table('support_tickets')->where('id', $ticket->id)->update(['user_seen_at' => now()]);

        $messages = $ticket->messages()
            ->where('id', '>', (int) $request->query('after', 0))
            ->get()
            ->map->toChatArray()
            ->values();

        return response()->json([
            'ticket'   => ['code' => $ticket->code, 'status' => $ticket->status],
            'messages' => $messages,
        ]);
    }

    /** The visitor sends another message in their chat. */
    public function send(Request $request): JsonResponse
    {
        $ticket = $this->ticket($request);

        if (! $ticket) {
            return response()->json(['message' => 'Please start a chat first.'], 404);
        }
        if ($ticket->status === SupportTicket::CLOSED) {
            return response()->json(['message' => 'This chat was closed by our team. Please start a new chat.'], 409);
        }

        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);

        $message = SupportMessage::create([
            'support_ticket_id' => $ticket->id,
            'sender_role'       => SupportMessage::USER,
            'sender_id'         => $ticket->user_id,
            'body'              => trim($data['body']),
        ]);

        // A new message puts the chat back in the admin's "waiting" list.
        $ticket->update(['status' => SupportTicket::OPEN, 'user_seen_at' => now()]);

        return response()->json($message->toChatArray());
    }

    /** "New chat": forget the current chat in this browser (the ticket stays for the admins). */
    public function reset(Request $request): JsonResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return response()->json(['ok' => true]);
    }

    private function ticket(Request $request): ?SupportTicket
    {
        $id = $request->session()->get(self::SESSION_KEY);

        return $id ? SupportTicket::find($id) : null;
    }
}

<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Jobs\ScanMessage;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Models\RefundAttachment;
use App\Services\Uploads;
use App\Services\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Customer <-> provider chat, price negotiation and the deal lifecycle.
 */
class ConversationController extends Controller
{
    public function index(Request $request)
    {
        $user   = $request->user();
        $column = $user->isProvider() ? 'provider_id' : 'customer_id';

        $conversations = Conversation::with(['customer', 'provider', 'skill', 'latestMessage'])
            ->where($column, $user->id)
            ->orderByDesc('updated_at')
            ->get();

        return view('conversations.index', compact('conversations'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'provider_id' => ['required', 'integer',
                Rule::exists('users', 'id')->where('role', 'provider')->where('is_active', true)],
            'skill_id'    => ['nullable', 'integer', 'exists:skills,id'],
            'body'        => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $customer = $request->user();

        // Re-use an open conversation with the same provider instead of creating duplicates.
        $conversation = Conversation::where('customer_id', $customer->id)
            ->where('provider_id', $data['provider_id'])
            ->whereIn('status', [Conversation::NEGOTIATING, Conversation::DEAL])
            ->first();

        if (! $conversation) {
            $conversation = Conversation::create([
                'customer_id' => $customer->id,
                'provider_id' => $data['provider_id'],
                'skill_id'    => $data['skill_id'] ?? null,
                'status'      => Conversation::NEGOTIATING,
            ]);
        }

        $this->postMessage($conversation, $customer, $data['body']);

        return redirect()->route('conversations.show', $conversation);
    }

    public function show(Request $request, Conversation $conversation)
    {
        $this->authorizeParticipant($request, $conversation);

        $conversation->load(['customer', 'provider.providerProfile', 'skill', 'review', 'messages', 'refundAttachments']);

        return view('conversations.show', compact('conversation'));
    }

    /** JSON endpoint: messages newer than ?after=ID (polling fallback for real-time). */
    public function poll(Request $request, Conversation $conversation)
    {
        $this->authorizeParticipant($request, $conversation);

        $messages = $conversation->messages()
            ->where('id', '>', (int) $request->query('after', 0))
            ->orderBy('id')
            ->get()
            ->map(fn (Message $m) => $m->toChatArray());

        return response()->json($messages);
    }

    public function send(Request $request, Conversation $conversation)
    {
        $this->authorizeParticipant($request, $conversation);
        abort_if($conversation->status === Conversation::CANCELLED, 403, 'This conversation is closed.');

        $data = $request->validate(
            [
                'body' => ['nullable', 'string', 'max:2000', 'required_without:attachment'],
                'attachment' => ['nullable', ...Uploads::rules()],
            ],
            ['body.required_without' => 'Type a message or attach a file.'] + Uploads::messages('attachment')
        );

        $attachment = null;
        if ($request->hasFile('attachment')) {
            $attachment = Uploads::store($request->file('attachment'), 'chat/' . $conversation->id);
        }

        $message = $this->postMessage($conversation, $request->user(), trim((string) ($data['body'] ?? '')), 'text', $attachment);

        return $request->expectsJson()
            ? response()->json($message->toChatArray())
            : back();
    }

    /** Either side can put a price + time on the table. */
    public function propose(Request $request, Conversation $conversation)
    {
        $this->authorizeParticipant($request, $conversation);
        abort_unless($conversation->status === Conversation::NEGOTIATING, 403, 'A deal is already agreed or closed.');

        $data = $request->validate([
            'price'        => ['required', 'integer', 'min:1', 'max:5000'],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'skill_id'     => ['nullable', 'integer', 'exists:skills,id'],
        ]);

        $user = $request->user();

        $conversation->update([
            'proposed_price' => $data['price'],
            'proposed_time'  => $data['scheduled_at'],
            'proposed_by'    => $user->id,
            'skill_id'       => $data['skill_id'] ?? $conversation->skill_id,
        ]);

        $this->postMessage(
            $conversation,
            $user,
            "{$user->name} proposed RM {$data['price']} on " . $conversation->proposed_time->format('d M Y, H:i') . '.',
            'system'
        );

        return back()->with('status', 'Offer sent. Waiting for the other person to accept.');
    }

    public function accept(Request $request, Conversation $conversation)
    {
        $this->authorizeParticipant($request, $conversation);
        $user = $request->user();

        abort_unless(
            $conversation->status === Conversation::NEGOTIATING
            && $conversation->proposed_price
            && $conversation->proposed_by !== $user->id,
            403,
            'There is no offer for you to accept.'
        );

        $conversation->update([
            'status'       => Conversation::DEAL,
            'agreed_price' => $conversation->proposed_price,
            'scheduled_at' => $conversation->proposed_time,
        ]);

        $this->postMessage(
            $conversation,
            $user,
            "Deal agreed: RM {$conversation->agreed_price} on " . $conversation->scheduled_at->format('d M Y, H:i') . '.',
            'system'
        );

        return back()->with('status', 'Deal agreed!');
    }

    /** Customer pays Servora. Servora holds the money until the job is confirmed. */
    public function pay(Request $request, Conversation $conversation)
    {
        abort_unless($conversation->customer_id === $request->user()->id, 403, 'Only the customer can pay.');
        abort_unless(
            $conversation->status === Conversation::DEAL && $conversation->agreed_price,
            403,
            'There is no agreed deal to pay for.'
        );

        $customerId = $request->user()->id;

        // One transaction: mark the deal paid AND take the money from the wallet.
        // If the balance is too low, everything is rolled back.
        try {
            $paid = DB::transaction(function () use ($conversation, $customerId) {
                if (! $conversation->markPaid()) {
                    return false;
                }

                $conversation->loadMissing(['provider', 'skill']);

                $debit = Wallet::debit(
                    $customerId,
                    (int) $conversation->agreed_price,
                    WalletTransaction::PAYMENT,
                    'Payment held for ' . ($conversation->skill?->name ?? 'a service') . ' with ' . $conversation->provider->name,
                    $conversation->id
                );

                if (! $debit) {
                    throw new \DomainException('insufficient');
                }

                return true;
            });
        } catch (\DomainException $e) {
            $balance = (int) $request->user()->fresh()->wallet_balance;
            $missing = max(1, (int) $conversation->agreed_price - $balance);

            return redirect()->route('wallet.index', ['need' => $missing])
                ->with('warning', "Your wallet has RM {$balance} but this job costs RM {$conversation->agreed_price}. Top up at least RM {$missing}, then pay again.");
        }

        if (! $paid) {
            return back()->with('status', 'This deal was already paid.');
        }

        $this->postMessage(
            $conversation,
            $request->user(),
            "RM {$conversation->agreed_price} was paid from the customer's wallet and is now held by Servora. The provider can start the job.",
            'system'
        );

        return back()->with('status', 'Paid from your wallet. Servora holds the money until you confirm the job is done.');
    }

    /** Customer confirms the job is done: the held money is released to the provider. */
    public function complete(Request $request, Conversation $conversation)
    {
        abort_unless($conversation->customer_id === $request->user()->id, 403, 'Only the customer can confirm the job.');
        abort_unless($conversation->status === Conversation::DEAL, 403);
        abort_unless(
            $conversation->payment_status === Conversation::PAY_HELD,
            403,
            'Please pay Servora first. The money is held until you confirm the job.'
        );

        if ($conversation->hasPendingRefund()) {
            return back()->with('warning', 'You asked for a refund on this job. Please wait for the admin decision before releasing the payment.');
        }

        // One transaction: complete the job AND pay the provider's wallet (price minus commission).
        $released = DB::transaction(function () use ($conversation) {
            if (! $conversation->release()) {
                return false;
            }

            $conversation->refresh();

            Wallet::credit(
                $conversation->provider_id,
                $conversation->providerPayout(),
                WalletTransaction::EARNING,
                'Earning from ' . ($conversation->skill?->name ?? 'a job')
                    . " (RM {$conversation->agreed_price} less RM {$conversation->effectiveCommission()} commission)",
                $conversation->id
            );

            return true;
        });

        if (! $released) {
            return back()->with('status', 'This job was already completed.');
        }

        $this->postMessage(
            $conversation,
            $request->user(),
            "Job completed. Servora released RM {$conversation->providerPayout()} to the provider's wallet "
            . "(RM {$conversation->effectiveCommission()} Servora commission). "
            . 'The customer can now leave an anonymous review.',
            'system'
        );

        return back()->with('status', "Payment released to the provider's wallet. Please leave a review!");
    }

    /** Customer asks for the held money back. A reason is required and an admin approves or rejects it. */
    public function requestRefund(Request $request, Conversation $conversation)
    {
        abort_unless($conversation->customer_id === $request->user()->id, 403, 'Only the customer can request a refund.');
        abort_unless(
            $conversation->status === Conversation::DEAL && $conversation->payment_status === Conversation::PAY_HELD,
            403,
            'A refund can only be requested while Servora is holding your payment.'
        );

        $data = $request->validate(
            [
                'reason'     => ['required', 'string', 'min:15', 'max:500'],
                'evidence'   => ['nullable', 'array', 'max:3'],
                'evidence.*' => Uploads::rules(),
            ],
            Uploads::messages('evidence.*') + [
                'evidence.max'    => 'You can attach up to 3 files.',
                'reason.required' => 'Please tell us why you want a refund.',
                'reason.min'      => 'Please explain in a little more detail (at least 15 characters).',
                'reason.max'      => 'Please keep the reason under 500 characters.',
            ]
        );

        $reason = trim(preg_replace('/\s+/u', ' ', $data['reason']));

        if (! $conversation->requestRefund($reason)) {
            return back()->with('warning', 'A refund request for this job is already waiting for review, or the job has changed.');
        }

        // A new request replaces the evidence of an earlier rejected one.
        foreach ($conversation->refundAttachments as $old) {
            Uploads::delete($old->path);
            $old->delete();
        }
        foreach ((array) $request->file('evidence', []) as $file) {
            [$path, $name] = Uploads::store($file, 'refunds/' . $conversation->id);
            RefundAttachment::create(['conversation_id' => $conversation->id, 'path' => $path, 'original_name' => $name]);
        }

        $this->postMessage(
            $conversation,
            $request->user(),
            'The customer requested a refund. A Servora admin will review the reason and decide. The payment stays held until then.',
            'system'
        );

        return back()->with('status', 'Refund request sent. A Servora admin will review your reason and reply here in the chat.');
    }

    public function cancel(Request $request, Conversation $conversation)
    {
        $this->authorizeParticipant($request, $conversation);
        abort_unless(
            in_array($conversation->status, [Conversation::NEGOTIATING, Conversation::DEAL], true),
            403
        );

        // Money is held: a customer must ask for a refund with a reason (an admin decides).
        // A provider who cancels the job refunds the customer automatically.
        if ($conversation->payment_status === Conversation::PAY_HELD && $request->user()->id === $conversation->customer_id) {
            return back()->with('warning', 'Your payment is held by Servora. To get it back, use "Request a refund" and tell us why. An admin will review it.');
        }

        if ($conversation->payment_status === Conversation::PAY_HELD) {
            $refunded = DB::transaction(function () use ($conversation) {
                if (! $conversation->refund()) {
                    return false;
                }

                Wallet::credit(
                    $conversation->customer_id,
                    (int) $conversation->agreed_price,
                    WalletTransaction::REFUND,
                    'Refund: the request was cancelled',
                    $conversation->id
                );

                return true;
            });

            if (! $refunded) {
                return back()->with('status', 'This request has already changed. Please refresh the page.');
            }

            $this->postMessage(
                $conversation,
                $request->user(),
                "This request was cancelled. Servora refunded RM {$conversation->agreed_price} to the customer's wallet.",
                'system'
            );

            return back()->with('status', "Cancelled. The held payment was refunded to the customer's wallet.");
        }

        $conversation->update(['status' => Conversation::CANCELLED]);

        $this->postMessage($conversation, $request->user(), 'This request was cancelled.', 'system');

        return back()->with('status', 'Conversation cancelled.');
    }

    // ------------------------------------------------------------------

    private function authorizeParticipant(Request $request, Conversation $conversation): void
    {
        abort_unless($conversation->involves($request->user()), 403);
    }

    /**
     * Saves a message, keeps the provider's response-time average up to date
     * and broadcasts it. Chat still works if the WebSocket server is not running.
     */
    private function postMessage(Conversation $conversation, User $sender, string $body, string $kind = 'text', ?array $attachment = null): Message
    {
        if ($kind === 'text' && $sender->id === $conversation->provider_id) {
            $this->recordResponseTime($conversation);
        }

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => $sender->id,
            'kind'            => $kind,
            'body'            => $body,
            'attachment_path' => $attachment[0] ?? null,
            'attachment_name' => $attachment[1] ?? null,
        ]);

        $conversation->touch();

        try {
            broadcast(new MessageSent($message));
        } catch (\Throwable $e) {
            report($e); // Reverb is down: the page's 3-second polling will pick the message up.
        }

        // Safety check runs right after the response is sent, so chat never waits for it.
        if ($kind === 'text' && $body !== '' && config('servora.guard.enabled')) {
            try {
                ScanMessage::dispatchAfterResponse($message->id);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $message;
    }

    /** If the provider is answering a waiting customer message, log how long it took. */
    private function recordResponseTime(Conversation $conversation): void
    {
        $last = $conversation->messages()->where('kind', 'text')->latest('id')->first();

        if (! $last || $last->sender_id !== $conversation->customer_id) {
            return;
        }

        $minutes = (int) min(round(abs($last->created_at->diffInMinutes(now()))), 1440);

        $profile = ProviderProfile::where('user_id', $conversation->provider_id)->first();
        if (! $profile) {
            return;
        }

        $samples = (int) $profile->response_samples;
        $average = $profile->response_avg_minutes === null
            ? $minutes
            : (int) round((($profile->response_avg_minutes * $samples) + $minutes) / ($samples + 1));

        $profile->update([
            'response_avg_minutes' => $average,
            'response_samples'     => $samples + 1,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Events\MessageSent;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\WalletTransaction;
use App\Services\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Demo payments overview.
 * A customer cannot take held money back alone: they send a refund request with a reason,
 * and the admin reads the reason and approves or rejects it here.
 */
class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->input('filter');

        $query = Conversation::with(['customer', 'provider', 'skill'])
            ->where('payment_status', '!=', Conversation::PAY_UNPAID)
            ->latest('updated_at');

        if ($filter === 'requests') {
            $query->where('payment_status', Conversation::PAY_HELD)
                ->where('refund_status', Conversation::REFUND_REQUESTED);
        } elseif (in_array($filter, [Conversation::PAY_HELD, Conversation::PAY_RELEASED, Conversation::PAY_REFUNDED], true)) {
            $query->where('payment_status', $filter);
        }

        $totals = [
            'held'       => (int) Conversation::where('payment_status', Conversation::PAY_HELD)->sum('agreed_price'),
            'released'   => (int) Conversation::where('payment_status', Conversation::PAY_RELEASED)->sum('agreed_price'),
            'commission' => (int) Conversation::where('payment_status', Conversation::PAY_RELEASED)->sum('commission_amount'),
            'refunded'   => (int) Conversation::where('payment_status', Conversation::PAY_REFUNDED)->sum('agreed_price'),
        ];

        // Requests waiting for a decision, oldest first, always shown at the top.
        $requests = Conversation::with(['customer', 'provider', 'skill', 'refundAttachments'])
            ->where('payment_status', Conversation::PAY_HELD)
            ->where('refund_status', Conversation::REFUND_REQUESTED)
            ->orderBy('refund_requested_at')
            ->get();

        return view('admin.payments', [
            'payments' => $query->paginate(15)->withQueryString(),
            'totals'   => $totals,
            'requests' => $requests,
            'filter'   => $filter,
        ]);
    }

    /** Approve: the reason is accepted, the held money goes back to the customer's wallet. */
    public function approveRefund(Request $request, Conversation $conversation)
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        $note = trim((string) ($data['note'] ?? ''));
        $adminId = $request->user()->id;

        $done = DB::transaction(function () use ($conversation, $adminId, $note) {
            if (! $conversation->approveRefund($adminId, $note !== '' ? $note : null)) {
                return false;
            }

            Wallet::credit(
                $conversation->customer_id,
                (int) $conversation->agreed_price,
                WalletTransaction::REFUND,
                'Refund approved by a Servora admin',
                $conversation->id
            );

            return true;
        });

        abort_unless($done, 422, 'This refund request was already reviewed or is no longer valid.');

        $this->say(
            $conversation,
            $adminId,
            "A Servora admin approved the refund request. RM {$conversation->agreed_price} was returned to the customer's wallet and the job was cancelled."
            . ($note !== '' ? " Admin note: {$note}" : '')
        );

        return back()->with('status', "Refund approved: RM {$conversation->agreed_price} returned to {$conversation->customer->name}'s wallet.");
    }

    /** Reject: the money stays held. The admin must say why, and the customer sees it in the chat. */
    public function rejectRefund(Request $request, Conversation $conversation)
    {
        $data = $request->validate(
            ['note' => ['required', 'string', 'min:5', 'max:500']],
            ['note.required' => 'Please write why the refund is rejected, so the customer understands.']
        );
        $adminId = $request->user()->id;

        abort_unless(
            $conversation->rejectRefund($adminId, trim($data['note'])),
            422,
            'This refund request was already reviewed or is no longer valid.'
        );

        $this->say(
            $conversation,
            $adminId,
            'A Servora admin reviewed the refund request and did not approve it. The payment stays held. Admin note: ' . trim($data['note'])
        );

        return back()->with('status', 'Refund request rejected. The customer can see your note in the chat.');
    }

    /** Posts a system message into the customer-provider chat. */
    private function say(Conversation $conversation, int $adminId, string $body): void
    {
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => $adminId,
            'kind'            => 'system',
            'body'            => $body,
        ]);
        $conversation->touch();

        try {
            broadcast(new MessageSent($message));
        } catch (\Throwable $e) {
            report($e); // Reverb is down: the chat page polling will pick it up.
        }
    }
}

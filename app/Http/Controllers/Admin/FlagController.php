<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MessageFlag;
use Illuminate\Http\Request;

/**
 * Admin reviews messages the chat safety checker flagged.
 * Dismiss = false alarm. Confirm = real problem, the sender is suspended.
 */
class FlagController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->input('filter', MessageFlag::OPEN);

        $query = MessageFlag::with(['message.sender', 'conversation.customer', 'conversation.provider', 'reviewer'])
            ->orderByRaw("CASE risk WHEN 'high' THEN 0 ELSE 1 END")
            ->latest('id');

        if (in_array($filter, [MessageFlag::OPEN, MessageFlag::CONFIRMED, MessageFlag::DISMISSED], true)) {
            $query->where('status', $filter);
        } else {
            $filter = 'all';
        }

        $stats = [
            'open'      => MessageFlag::where('status', MessageFlag::OPEN)->count(),
            'high'      => MessageFlag::where('status', MessageFlag::OPEN)->where('risk', 'high')->count(),
            'confirmed' => MessageFlag::where('status', MessageFlag::CONFIRMED)->count(),
            'dismissed' => MessageFlag::where('status', MessageFlag::DISMISSED)->count(),
        ];

        return view('admin.flags', [
            'flags'   => $query->paginate(15)->withQueryString(),
            'stats'   => $stats,
            'filter'  => $filter,
            'aiOn'    => (bool) config('servora.guard.ai_key'),
            'guardOn' => (bool) config('servora.guard.enabled'),
        ]);
    }

    public function dismiss(Request $request, MessageFlag $flag)
    {
        $ok = $this->review($flag, MessageFlag::DISMISSED, $request);
        abort_unless($ok, 422, 'This flag was already reviewed.');

        return back()->with('status', 'Marked as a false alarm.');
    }

    public function confirm(Request $request, MessageFlag $flag)
    {
        $ok = $this->review($flag, MessageFlag::CONFIRMED, $request);
        abort_unless($ok, 422, 'This flag was already reviewed.');

        $sender = $flag->message?->sender;
        if ($sender && ! $sender->isAdmin()) {
            $sender->update([
                'is_active'         => false,
                'suspension_reason' => mb_substr('Flagged chat message: ' . implode('; ', $flag->reasons ?? []), 0, 255),
            ]);

            return back()->with('status', "Confirmed. {$sender->name} has been suspended.");
        }

        return back()->with('status', 'Confirmed.');
    }

    /** Atomic open -> reviewed, so two admins cannot review the same flag twice. */
    private function review(MessageFlag $flag, string $to, Request $request): bool
    {
        return MessageFlag::where('id', $flag->id)
            ->where('status', MessageFlag::OPEN)
            ->update([
                'status'      => $to,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]) === 1;
    }
}

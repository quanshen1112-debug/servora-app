<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use Illuminate\Http\Request;

/**
 * Read-only view of customer <-> provider conversations for safety and dispute handling.
 * Users are told about this on the chat page.
 */
class ChatController extends Controller
{
    public function index(Request $request)
    {
        $query = Conversation::with(['customer', 'provider', 'skill', 'latestMessage'])
            ->withCount('messages')
            ->latest('updated_at');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($term = trim((string) $request->input('q'))) {
            $like = '%' . $term . '%';
            $query->where(function ($w) use ($like) {
                $w->whereHas('customer', fn ($u) => $u->where('name', 'like', $like))
                    ->orWhereHas('provider', fn ($u) => $u->where('name', 'like', $like));
            });
        }

        return view('admin.chats.index', [
            'conversations' => $query->paginate(15)->withQueryString(),
        ]);
    }

    public function show(Conversation $conversation)
    {
        $conversation->load(['customer', 'provider', 'skill', 'review', 'messages.sender', 'messages.flag']);

        return view('admin.chats.show', compact('conversation'));
    }
}

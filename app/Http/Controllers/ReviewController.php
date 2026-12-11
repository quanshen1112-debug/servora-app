<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Review;
use Illuminate\Http\Request;

/**
 * Customers rate a provider once the job is completed. Reviews are shown anonymously.
 */
class ReviewController extends Controller
{
    public function create(Request $request, Conversation $conversation)
    {
        $this->authorizeReview($request, $conversation);

        $conversation->load(['provider.providerProfile', 'skill']);

        return view('reviews.create', compact('conversation'));
    }

    public function store(Request $request, Conversation $conversation)
    {
        $this->authorizeReview($request, $conversation);

        $data = $request->validate([
            'rating'            => ['required', 'integer', 'between:1,5'],
            'efficiency_rating' => ['required', 'integer', 'between:1,5'],
            'comment'           => ['nullable', 'string', 'max:1000'],
        ]);

        Review::create($data + [
            'conversation_id' => $conversation->id,
            'customer_id'     => $conversation->customer_id,
            'provider_id'     => $conversation->provider_id,
        ]);

        return redirect()
            ->route('conversations.show', $conversation)
            ->with('status', 'Thank you! Your review was posted anonymously.');
    }

    private function authorizeReview(Request $request, Conversation $conversation): void
    {
        abort_unless($conversation->customer_id === $request->user()->id, 403);
        abort_unless($conversation->status === Conversation::COMPLETED, 403, 'You can review once the job is completed.');
        abort_if($conversation->review()->exists(), 403, 'You already reviewed this job.');
    }
}

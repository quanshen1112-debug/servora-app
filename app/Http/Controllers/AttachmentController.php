<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\RefundAttachment;
use App\Models\TopupRequest;
use App\Services\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Opens chat files and refund evidence.
 * Only the customer, the provider of that conversation, and admins can open them.
 */
class AttachmentController extends Controller
{
    public function message(Request $request, Message $message)
    {
        $this->authorizeFor($request, $message->conversation);

        return $this->serve($message->attachment_path, $message->attachment_name);
    }

    public function refund(Request $request, RefundAttachment $attachment)
    {
        $this->authorizeFor($request, $attachment->conversation);

        return $this->serve($attachment->path, $attachment->original_name);
    }

    /** Top-up payment proof: only the user who sent it and admins. */
    public function topup(Request $request, TopupRequest $topup)
    {
        $user = $request->user();
        abort_unless($user && ($user->isAdmin() || $user->id === $topup->user_id), 403);

        return $this->serve($topup->proof_path, $topup->proof_name);
    }

    private function authorizeFor(Request $request, $conversation): void
    {
        $user = $request->user();
        abort_unless($user && ($user->isAdmin() || $conversation->involves($user)), 403);
    }

    private function serve(?string $path, ?string $name)
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type'           => Uploads::mimeFor($path),
            'Content-Disposition'    => 'inline; filename="' . addslashes($name ?: basename($path)) . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, max-age=3600',
        ]);
    }
}

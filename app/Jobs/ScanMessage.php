<?php

namespace App\Jobs;

use App\Models\Message;
use App\Services\ChatGuard;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Runs the chat safety check for one message.
 * Dispatched with dispatchAfterResponse(), so it runs right after the chat reply is sent
 * and no queue worker is needed.
 */
class ScanMessage
{
    use Dispatchable;

    public function __construct(public int $messageId)
    {
    }

    public function handle(): void
    {
        try {
            $message = Message::find($this->messageId);

            if ($message) {
                ChatGuard::inspect($message);
            }
        } catch (\Throwable $e) {
            report($e); // A checker problem must never break the chat.
        }
    }
}

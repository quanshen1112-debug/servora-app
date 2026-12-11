<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Message extends Model
{
    protected $fillable = ['conversation_id', 'sender_id', 'kind', 'body', 'attachment_path', 'attachment_name'];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /** Set when the chat safety checker found this message risky. */
    public function flag(): HasOne
    {
        return $this->hasOne(MessageFlag::class);
    }

    /** Shape used by the chat page, the polling endpoint and the broadcast event. */
    public function toChatArray(): array
    {
        return [
            'id'        => $this->id,
            'sender_id' => $this->sender_id,
            'kind'      => $this->kind,
            'body'      => $this->body,
            'time'      => $this->created_at->format('d M, H:i'),
            'attachment' => $this->attachmentArray(),
        ];
    }

    /** File or photo sent with this message (null when there is none). */
    public function attachmentArray(): ?array
    {
        if (! $this->attachment_path) {
            return null;
        }

        return [
            'url'      => route('attachments.message', $this->id),
            'name'     => $this->attachment_name,
            'is_image' => \App\Services\Uploads::isImage($this->attachment_path),
        ];
    }
}

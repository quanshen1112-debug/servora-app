<?php

namespace App\Models;

use App\Services\Uploads;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Evidence (photo / PDF) attached to a refund request. */
class RefundAttachment extends Model
{
    protected $fillable = ['conversation_id', 'path', 'original_name'];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function isImage(): bool
    {
        return Uploads::isImage($this->path);
    }

    public function url(): string
    {
        return route('attachments.refund', $this->id);
    }
}

<?php

namespace App\Models;

use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'body', 'photo_path'])]
class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    /**
     * A new message moves its conversation to the top of the list.
     *
     * @var list<string>
     */
    protected $touches = ['conversation'];

    /**
     * The time as a chat list shows it: 14:05, Yesterday or 18/11/2026.
     */
    public function shortTime(): string
    {
        return match (true) {
            $this->created_at->isToday() => $this->created_at->format('H:i'),
            $this->created_at->isYesterday() => __('Yesterday'),
            default => $this->created_at->format('d/m/Y'),
        };
    }

    /**
     * The last line a chat list shows: the text, or "📷 Photo".
     */
    public function preview(): string
    {
        return $this->body ?? '📷 '.__('Photo');
    }

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use App\Events\ReceiptsUpdated;
use Database\Factories\ConversationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'is_group'])]
class Conversation extends Model
{
    /** @use HasFactory<ConversationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_group' => 'boolean'];
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('last_delivered_at', 'last_read_at')
            ->withTimestamps();
    }

    /** @return HasMany<Message, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /** @return HasOne<Message, $this> */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /**
     * The other person in a one-to-one chat.
     */
    public function otherMember(User $user): ?User
    {
        return $this->users->firstWhere('id', '!=', $user->id);
    }

    /**
     * What this chat is called on the user's screen.
     */
    public function titleFor(User $user): string
    {
        if ($this->is_group) {
            return $this->name;
        }

        return $this->otherMember($user)->name ?? $user->name;
    }

    /**
     * The ticks under a message: read when every other member has read up to it,
     * delivered when it reached all of them, sent until then.
     */
    public function statusOf(Message $message): string
    {
        $others = $this->users->where('id', '!=', $message->user_id);

        $reachedAll = fn (string $receipt) => $others->every(
            fn (User $user) => $user->pivot->{$receipt} !== null && $message->created_at->lte($user->pivot->{$receipt})
        );

        return match (true) {
            $reachedAll('last_read_at') => 'read',
            $reachedAll('last_delivered_at') => 'delivered',
            default => 'sent',
        };
    }

    /**
     * Messages from the others since this member's receipt (last_delivered_at or last_read_at).
     *
     * @return HasMany<Message, $this>
     */
    public function messagesAfter(string $receipt, User $user): HasMany
    {
        $since = $this->users()->whereKey($user->id)->first()?->pivot->{$receipt};

        return $this->messages()
            ->where('user_id', '!=', $user->id)
            ->when($since, fn ($query) => $query->where('created_at', '>', $since));
    }

    public function markAsDelivered(User $user): void
    {
        if (! $this->messagesAfter('last_delivered_at', $user)->exists()) {
            return;
        }

        $this->users()->updateExistingPivot($user->id, ['last_delivered_at' => now()]);

        broadcast(new ReceiptsUpdated($this))->toOthers();
    }

    public function markAsRead(User $user): void
    {
        if (! $this->messagesAfter('last_read_at', $user)->exists()) {
            return;
        }

        $this->users()->updateExistingPivot($user->id, ['last_delivered_at' => now(), 'last_read_at' => now()]);

        broadcast(new ReceiptsUpdated($this))->toOthers();
    }

    public function hasMember(User $user): bool
    {
        return $this->users()->whereKey($user->id)->exists();
    }

    /**
     * The chat between two people: the one they already have, or a new one.
     */
    public static function between(User $one, User $other): self
    {
        $existing = static::query()
            ->where('is_group', false)
            ->whereHas('users', fn ($query) => $query->whereKey($one->id))
            ->whereHas('users', fn ($query) => $query->whereKey($other->id))
            ->first();

        if ($existing) {
            return $existing;
        }

        $conversation = static::create();
        $conversation->users()->attach([$one->id, $other->id]);

        return $conversation;
    }
}

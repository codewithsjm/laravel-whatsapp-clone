<?php

namespace App\Models;

use Database\Factories\ConversationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    /** @use HasFactory<ConversationFactory> */
    use HasFactory;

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
        return $this->otherMember($user)->name ?? $user->name;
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

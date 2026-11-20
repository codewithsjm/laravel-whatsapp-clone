<?php

namespace App\Events;

use App\Models\Message;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Message $message) {}

    /**
     * Everyone who has this chat open listens on its private channel.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        $others = $this->message->conversation->users->where('id', '!=', $this->message->user_id);

        return [
            new PrivateChannel('conversation.'.$this->message->conversation_id),
            ...$others->map(fn (User $user) => new PrivateChannel('App.Models.User.'.$user->id))->values(),
        ];
    }

    /**
     * What the browsers receive: just enough to know something changed.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return ['id' => $this->message->id, 'conversation_id' => $this->message->conversation_id];
    }
}

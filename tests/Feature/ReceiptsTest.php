<?php

use App\Events\ReceiptsUpdated;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

test('a message goes from sent to delivered to read', function () {
    [$zawadi, $amani] = User::factory()->count(2)->create();
    $conversation = Conversation::between($zawadi, $amani);
    $message = $conversation->messages()->create(['user_id' => $zawadi->id, 'body' => 'Umefika?']);
    $status = fn () => $conversation->fresh()->statusOf($message);

    expect($status())->toBe('sent');

    $this->travel(1)->seconds();
    $conversation->markAsDelivered($amani);
    expect($status())->toBe('delivered');

    $this->travel(1)->seconds();
    $conversation->markAsRead($amani);
    expect($status())->toBe('read');
});

test('opening a chat reads it and tells the sender', function () {
    Event::fake([ReceiptsUpdated::class]);
    [$zawadi, $amani] = User::factory()->count(2)->create();
    $conversation = Conversation::between($zawadi, $amani);
    $conversation->messages()->create(['user_id' => $amani->id, 'body' => 'Mambo!']);
    $this->travel(1)->seconds();

    Livewire::actingAs($zawadi)->test('chat-room', ['conversation' => $conversation]);

    expect($conversation->messagesAfter('last_read_at', $zawadi)->count())->toBe(0);
    Event::assertDispatched(ReceiptsUpdated::class);
});

test('opening the chat list delivers waiting messages', function () {
    [$zawadi, $amani] = User::factory()->count(2)->create();
    $conversation = Conversation::between($zawadi, $amani);
    $message = $conversation->messages()->create(['user_id' => $amani->id, 'body' => 'Habari?']);
    $this->travel(1)->seconds();

    Livewire::actingAs($zawadi)->test('chat-list');

    expect($conversation->fresh()->statusOf($message))->toBe('delivered');
});

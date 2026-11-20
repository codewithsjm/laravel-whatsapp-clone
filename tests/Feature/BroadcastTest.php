<?php

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

test('sending a message broadcasts it to the chat', function () {
    Event::fake([MessageSent::class]);
    [$zawadi, $amani] = User::factory()->count(2)->create();
    $conversation = Conversation::between($zawadi, $amani);

    Livewire::actingAs($zawadi)->test('chat-room', ['conversation' => $conversation])
        ->set('body', 'Uko wapi?')
        ->call('send');

    Event::assertDispatched(MessageSent::class, function (MessageSent $event) use ($conversation) {
        return $event->broadcastOn()[0]->name === "private-conversation.{$conversation->id}";
    });
});

test('only members may listen to a chat', function () {
    [$zawadi, $amani, $juma] = User::factory()->count(3)->create();
    $conversation = Conversation::between($zawadi, $amani);

    $canListen = Broadcast::driver()->getChannels()->get('conversation.{conversation}');

    expect($canListen($amani, $conversation))->toBeTrue()
        ->and($canListen($juma, $conversation))->toBeFalse();
});

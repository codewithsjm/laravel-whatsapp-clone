<?php

use App\Models\Conversation;
use App\Models\User;
use Livewire\Livewire;

test('the list counts messages I have not read', function () {
    [$zawadi, $amani] = User::factory()->count(2)->create();
    $conversation = Conversation::between($zawadi, $amani);
    $conversation->messages()->create(['user_id' => $amani->id, 'body' => 'Uko wapi?']);
    $conversation->messages()->create(['user_id' => $amani->id, 'body' => 'Nipigie!']);
    $conversation->messages()->create(['user_id' => $zawadi->id, 'body' => 'Mine do not count']);

    $list = Livewire::actingAs($zawadi)->test('chat-list');
    expect($list->instance()->conversations->first()->unread_count)->toBe(2);

    $this->travel(1)->seconds();
    $conversation->markAsRead($zawadi);

    $list = Livewire::actingAs($zawadi)->test('chat-list');
    expect($list->instance()->conversations->first()->unread_count)->toBe(0);
});

test('a message in another chat shows a toast', function () {
    [$zawadi, $amani] = User::factory()->count(2)->create();
    $conversation = Conversation::between($zawadi, $amani);
    $message = $conversation->messages()->create(['user_id' => $amani->id, 'body' => 'Mambo vipi?']);

    Livewire::actingAs($zawadi)->test('chat-list')
        ->call('messageArrived', ['id' => $message->id, 'conversation_id' => $conversation->id])
        ->assertDispatched('new-message', title: $amani->name, body: 'Mambo vipi?');
});

test('the open chat shows no toast', function () {
    [$zawadi, $amani] = User::factory()->count(2)->create();
    $conversation = Conversation::between($zawadi, $amani);
    $message = $conversation->messages()->create(['user_id' => $amani->id, 'body' => 'Mambo vipi?']);

    Livewire::actingAs($zawadi)->test('chat-list', ['active' => $conversation->id])
        ->call('messageArrived', ['id' => $message->id, 'conversation_id' => $conversation->id])
        ->assertNotDispatched('new-message');
});

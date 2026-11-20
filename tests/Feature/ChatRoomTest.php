<?php

use App\Models\Conversation;
use App\Models\User;
use Livewire\Livewire;

test('members can open their chat', function () {
    [$zawadi, $amani] = User::factory()->count(2)->create();
    $conversation = Conversation::between($zawadi, $amani);
    $conversation->messages()->create(['user_id' => $amani->id, 'body' => 'Habari za leo?']);

    $this->actingAs($zawadi)->get(route('chats', $conversation))
        ->assertOk()
        ->assertSee('Habari za leo?');
});

test('the chat room whispers on its own channel', function () {
    [$zawadi, $amani] = User::factory()->count(2)->create();
    $conversation = Conversation::between($zawadi, $amani);

    Livewire::actingAs($zawadi)->test('chat-room', ['conversation' => $conversation])
        ->assertSeeHtml("typing({$conversation->id},")
        ->assertSeeHtml('x-on:keydown="whisper()"');
});

test('nobody else can open it', function () {
    [$zawadi, $amani, $juma] = User::factory()->count(3)->create();
    $conversation = Conversation::between($zawadi, $amani);

    $this->actingAs($juma)->get(route('chats', $conversation))->assertForbidden();
});

test('sending saves the message', function () {
    [$zawadi, $amani] = User::factory()->count(2)->create();
    $conversation = Conversation::between($zawadi, $amani);

    Livewire::actingAs($zawadi)->test('chat-room', ['conversation' => $conversation])
        ->set('body', 'Nzuri sana!')
        ->call('send')
        ->assertSet('body', '')
        ->assertDispatched('chat-updated')
        ->assertSee('Nzuri sana!');

    expect($conversation->messages()->sole())
        ->body->toBe('Nzuri sana!')
        ->user_id->toBe($zawadi->id);
});

test('an empty message is not sent', function () {
    [$zawadi, $amani] = User::factory()->count(2)->create();
    $conversation = Conversation::between($zawadi, $amani);

    Livewire::actingAs($zawadi)->test('chat-room', ['conversation' => $conversation])
        ->set('body', '')
        ->call('send')
        ->assertHasErrors(['body' => 'required_without']);

    expect($conversation->messages()->count())->toBe(0);
});

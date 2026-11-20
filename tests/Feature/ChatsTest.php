<?php

use App\Models\Conversation;
use App\Models\User;
use Livewire\Livewire;

test('guests are sent to the login page', function () {
    $this->get(route('chats'))->assertRedirect(route('login'));
});

test('the list shows my chats and their last message', function () {
    [$zawadi, $amani, $juma, $rehema] = User::factory()->count(4)->create();
    Conversation::between($zawadi, $amani)->messages()->create(['user_id' => $amani->id, 'body' => 'Mambo!']);
    Conversation::between($juma, $rehema)->messages()->create(['user_id' => $juma->id, 'body' => 'Siri yetu']);

    $this->actingAs($zawadi)->get(route('chats'))->assertOk();

    Livewire::actingAs($zawadi)->test('chat-list')
        ->assertSee($amani->name)
        ->assertSee('Mambo!')
        ->assertDontSee('Siri yetu');
});

test('starting a chat opens the one we already have', function () {
    [$zawadi, $amani] = User::factory()->count(2)->create();
    $existing = Conversation::between($zawadi, $amani);

    Livewire::actingAs($zawadi)->test('chat-list')
        ->call('startChat', $amani->id)
        ->assertRedirect(route('chats', $existing));

    expect(Conversation::count())->toBe(1);
});

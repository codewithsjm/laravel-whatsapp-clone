<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('a photo is stored privately and only members can see it', function () {
    Storage::fake('local');
    [$zawadi, $amani, $juma] = User::factory()->count(3)->create();
    $conversation = Conversation::between($zawadi, $amani);

    Livewire::actingAs($zawadi)->test('chat-room', ['conversation' => $conversation])
        ->set('photo', UploadedFile::fake()->image('kilimanjaro.jpg'))
        ->call('send')
        ->assertHasNoErrors();

    $message = $conversation->messages()->sole();
    Storage::disk('local')->assertExists($message->photo_path);
    expect($message->preview())->toBe('📷 Photo');

    $this->actingAs($amani)->get(route('messages.photo', $message))->assertOk();
    $this->actingAs($juma)->get(route('messages.photo', $message))->assertForbidden();
});

test('only images can be sent', function () {
    [$zawadi, $amani] = User::factory()->count(2)->create();
    $conversation = Conversation::between($zawadi, $amani);

    Livewire::actingAs($zawadi)->test('chat-room', ['conversation' => $conversation])
        ->set('photo', UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'))
        ->assertHasErrors(['photo' => 'image']);
});

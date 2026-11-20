<?php

use App\Models\Conversation;
use App\Models\User;

test('two people share one conversation', function () {
    [$zawadi, $amani] = User::factory()->count(2)->create();

    $first = Conversation::between($zawadi, $amani);
    $again = Conversation::between($amani, $zawadi);

    expect($again->is($first))->toBeTrue()
        ->and($first->users)->toHaveCount(2)
        ->and(Conversation::count())->toBe(1);
});

test('only the two people are members', function () {
    [$zawadi, $amani, $juma] = User::factory()->count(3)->create();

    $conversation = Conversation::between($zawadi, $amani);

    expect($conversation->hasMember($zawadi))->toBeTrue()
        ->and($conversation->hasMember($juma))->toBeFalse();
});

test('a new message moves the conversation to the top', function () {
    [$zawadi, $amani, $juma] = User::factory()->count(3)->create();
    $withAmani = Conversation::between($zawadi, $amani);
    $this->travel(1)->minutes();
    $withJuma = Conversation::between($zawadi, $juma);
    $this->travel(1)->minutes();

    $withAmani->messages()->create(['user_id' => $amani->id, 'body' => 'Mambo!']);

    expect($zawadi->conversations->first()->is($withAmani))->toBeTrue()
        ->and($withAmani->latestMessage->body)->toBe('Mambo!');
});

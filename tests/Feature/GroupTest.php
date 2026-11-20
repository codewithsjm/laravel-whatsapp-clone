<?php

use App\Models\Conversation;
use App\Models\User;
use Livewire\Livewire;

test('creating a group adds me and the members', function () {
    [$zawadi, $amani, $juma] = User::factory()->count(3)->create();

    Livewire::actingAs($zawadi)->test('chat-list')
        ->set('groupName', 'Kilimanjaro Hike')
        ->set('members', [$amani->id, $juma->id])
        ->call('createGroup')
        ->assertHasNoErrors();

    $group = Conversation::sole();
    expect($group->is_group)->toBeTrue()
        ->and($group->titleFor($amani))->toBe('Kilimanjaro Hike')
        ->and($group->users->pluck('id')->sort()->values()->all())->toBe([$zawadi->id, $amani->id, $juma->id]);
});

test('a group needs a name and members', function () {
    Livewire::actingAs(User::factory()->create())->test('chat-list')
        ->call('createGroup')
        ->assertHasErrors(['groupName' => 'required', 'members' => 'required']);
});

test('a one-to-one chat is never a group', function () {
    [$zawadi, $amani] = User::factory()->count(2)->create();
    $group = Conversation::create(['name' => 'Wawili', 'is_group' => true]);
    $group->users()->attach([$zawadi->id, $amani->id]);

    expect(Conversation::between($zawadi, $amani)->is($group))->toBeFalse();
});

test('a group message is read only when everyone has read it', function () {
    [$zawadi, $amani, $juma] = User::factory()->count(3)->create();
    $group = Conversation::create(['name' => 'Safari', 'is_group' => true]);
    $group->users()->attach([$zawadi->id, $amani->id, $juma->id]);
    $message = $group->messages()->create(['user_id' => $zawadi->id, 'body' => 'Tunaondoka saa ngapi?']);
    $this->travel(1)->seconds();

    $group->markAsRead($amani);
    expect($group->fresh()->statusOf($message))->toBe('sent');

    $group->markAsRead($juma);
    expect($group->fresh()->statusOf($message))->toBe('read');
});

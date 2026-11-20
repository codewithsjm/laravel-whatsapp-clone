<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

test('every visit updates last seen', function () {
    $zawadi = User::factory()->create();
    $this->freezeSecond();

    $this->actingAs($zawadi)->get(route('chats'))->assertOk();

    expect($zawadi->fresh()->last_seen_at->equalTo(now()))->toBeTrue()
        ->and($zawadi->fresh()->lastSeen())->toBe('last seen today at '.now()->format('H:i'));
});

test('the online channel shares only your id and name', function () {
    $zawadi = User::factory()->create();

    $join = Broadcast::driver()->getChannels()->get('online');

    expect($join($zawadi))->toBe(['id' => $zawadi->id, 'name' => $zawadi->name]);
});

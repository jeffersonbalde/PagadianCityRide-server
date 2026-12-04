<?php

use App\Models\Ride;
use App\Models\RideMessage;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('tells the passenger when the driver last used the app, and the driver the same about the passenger', function () {
    $ride = Ride::factory()->accepted()->create();
    $ride->driver->forceFill(['last_seen_at' => now()->subMinutes(5)])->save();
    $ride->passenger->forceFill(['last_seen_at' => now()->subHours(2)])->save();

    Sanctum::actingAs($ride->passenger);

    $this->getJson(route('api.v1.rides.chat-status.show', $ride))
        ->assertOk()
        ->assertJsonPath('other_last_seen_at', $ride->driver->refresh()->last_seen_at->toIso8601String());

    Sanctum::actingAs($ride->driver);

    $this->getJson(route('api.v1.rides.chat-status.show', $ride))
        ->assertOk()
        ->assertJsonPath('other_last_seen_at', $ride->passenger->refresh()->last_seen_at->toIso8601String());
});

it('says whether the other person is in the app now', function () {
    $ride = Ride::factory()->accepted()->create();
    $ride->driver->recordPresence(open: true);

    Sanctum::actingAs($ride->passenger);

    $this->getJson(route('api.v1.rides.chat-status.show', $ride))->assertJsonPath('other_active', true);

    $ride->driver->recordPresence(open: false);

    $this->getJson(route('api.v1.rides.chat-status.show', $ride))->assertJsonPath('other_active', false);
});

it('says nothing when the other person never used the app', function () {
    $ride = Ride::factory()->accepted()->create();

    Sanctum::actingAs($ride->passenger);

    $this->getJson(route('api.v1.rides.chat-status.show', $ride))
        ->assertOk()
        ->assertJsonPath('other_last_seen_at', null)
        ->assertJsonPath('seen_up_to', null)
        ->assertJsonPath('seen_at', null);
});

it('tells the last message of the reader that the other person has seen', function () {
    $ride = Ride::factory()->accepted()->create();
    $seen = RideMessage::factory()->read()->create(['ride_id' => $ride->id, 'sender_id' => $ride->passenger_id]);
    RideMessage::factory()->create(['ride_id' => $ride->id, 'sender_id' => $ride->passenger_id]);
    RideMessage::factory()->read()->create(['ride_id' => $ride->id, 'sender_id' => $ride->driver_id]);

    Sanctum::actingAs($ride->passenger);

    $this->getJson(route('api.v1.rides.chat-status.show', $ride))
        ->assertOk()
        ->assertJsonPath('seen_up_to', $seen->id)
        ->assertJsonPath('seen_at', $seen->read_at->toIso8601String());
});

it('counts what the reader wrote on the other rides of the same two people', function () {
    $ride = Ride::factory()->completed()->create();
    $newer = Ride::factory()->accepted($ride->driver)->for($ride->passenger, 'passenger')->create();
    $seen = RideMessage::factory()->read()->create(['ride_id' => $ride->id, 'sender_id' => $ride->passenger_id]);

    Sanctum::actingAs($ride->passenger);

    $this->getJson(route('api.v1.rides.chat-status.show', $newer))
        ->assertOk()
        ->assertJsonPath('seen_up_to', $seen->id);
});

it('is only for the two people of the ride, and only once a driver took it', function () {
    $ride = Ride::factory()->accepted()->create();

    Sanctum::actingAs(User::factory()->create());

    $this->getJson(route('api.v1.rides.chat-status.show', $ride))->assertNotFound();

    $waiting = Ride::factory()->create();

    Sanctum::actingAs($waiting->passenger);

    $this->getJson(route('api.v1.rides.chat-status.show', $waiting))->assertForbidden();
});

it('needs a sign in', function () {
    $ride = Ride::factory()->accepted()->create();

    $this->getJson(route('api.v1.rides.chat-status.show', $ride))->assertUnauthorized();
});

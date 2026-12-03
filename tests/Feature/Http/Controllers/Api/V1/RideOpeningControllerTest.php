<?php

use App\Models\Ride;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('returns 401 without a token', function () {
    $this->postJson(route('api.v1.rides.opening.store', Ride::factory()->create()))->assertUnauthorized();
});

it('lets the passenger stop waiting for the chosen driver', function () {
    $ride = Ride::factory()->heldFor(onlineDriver())->create();

    Sanctum::actingAs($ride->passenger);

    $this->postJson(route('api.v1.rides.opening.store', $ride))->assertOk()->assertJsonPath('chosen_driver', null);

    expect($ride->refresh()->requested_driver_id)->toBeNull()
        ->and($ride->requested_driver_until)->toBeNull();
});

it('is not there for another passenger', function () {
    $ride = Ride::factory()->heldFor(onlineDriver())->create();

    Sanctum::actingAs(User::factory()->create());

    $this->postJson(route('api.v1.rides.opening.store', $ride))->assertNotFound();
});

it('is refused when every driver can see the request already', function () {
    $ride = Ride::factory()->create();

    Sanctum::actingAs($ride->passenger);

    $this->postJson(route('api.v1.rides.opening.store', $ride))->assertForbidden();
});

<?php

use App\Models\Ride;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('returns 401 without a token', function () {
    $this->postJson(route('api.v1.driver.rides.refusal.store', Ride::factory()->create()))->assertUnauthorized();
});

it('lets the chosen driver say no, which opens the request to every driver', function () {
    $driver = onlineDriver();
    $ride = Ride::factory()->heldFor($driver)->create();

    Sanctum::actingAs($driver);
    $this->postJson(route('api.v1.driver.rides.refusal.store', $ride))->assertNoContent();

    expect($ride->refresh()->requested_driver_until)->toBeNull()
        ->and($ride->requested_driver_id)->toBe($driver->id);
});

it('is not there for a driver who was not chosen, or for a request that is open already', function () {
    $chosen = onlineDriver();
    $ride = Ride::factory()->heldFor($chosen)->create();

    Sanctum::actingAs(onlineDriver());
    $this->postJson(route('api.v1.driver.rides.refusal.store', $ride))->assertNotFound();

    $ride->update(['requested_driver_until' => null]);
    Sanctum::actingAs($chosen);
    $this->postJson(route('api.v1.driver.rides.refusal.store', $ride))->assertNotFound();
});

it('returns 403 for a passenger', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson(route('api.v1.driver.rides.refusal.store', Ride::factory()->create()))->assertForbidden();
});

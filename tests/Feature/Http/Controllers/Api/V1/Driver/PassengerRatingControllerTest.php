<?php

use App\Models\DriverProfile;
use App\Models\Ride;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('saves the stars of the driver for the passenger', function () {
    $this->freezeTime();
    $ride = Ride::factory()->completed()->create();

    Sanctum::actingAs($ride->driver);

    $this->postJson(route('api.v1.driver.rides.passenger-rating.store', $ride), ['rating' => 4])
        ->assertCreated()
        ->assertJsonPath('passenger_rating', 4)
        ->assertJsonPath('passenger.rating_average', 4)
        ->assertJsonPath('passenger.ratings_count', 1);

    expect($ride->fresh()->passenger_rating)->toBe(4);
    expect($ride->fresh()->passenger_rated_at->toIso8601String())->toBe(now()->toIso8601String());
    expect($ride->fresh()->rating)->toBeNull();
});

it('shows the passenger their average, and not who gave which stars', function () {
    $passenger = User::factory()->create();
    Ride::factory()->for($passenger, 'passenger')->completed()->create(['passenger_rating' => 5]);
    Ride::factory()->for($passenger, 'passenger')->completed()->create(['passenger_rating' => 4]);
    $ride = Ride::factory()->for($passenger, 'passenger')->completed()->create();

    Sanctum::actingAs($passenger);

    $this->getJson(route('api.v1.me.show'))
        ->assertOk()
        ->assertJsonPath('rating_average', 4.5)
        ->assertJsonPath('ratings_count', 2);

    $this->getJson(route('api.v1.rides.show', $ride))->assertOk()->assertJsonMissingPath('passenger_rating');
});

it('shows the stars of the passenger to a driver who sees the request', function () {
    $passenger = User::factory()->create();
    Ride::factory()->for($passenger, 'passenger')->completed()->create(['passenger_rating' => 3]);
    Ride::factory()->for($passenger, 'passenger')->create();
    $driver = User::factory()->driver()->create();
    DriverProfile::factory()->for($driver)->onlineAt(7.8231, 123.4402)->create();

    Sanctum::actingAs($driver);

    $this->getJson(route('api.v1.driver.waiting-rides.index'))
        ->assertOk()
        ->assertJsonPath('0.passenger_rating_average', 3)
        ->assertJsonPath('0.passenger_ratings_count', 1)
        ->assertJsonMissingPath('0.photo_url');
});

it('returns 403 when the trip is not done or the passenger was already rated', function (Closure $ride, string $message) {
    $ride = $ride();

    Sanctum::actingAs($ride->driver);

    $this->postJson(route('api.v1.driver.rides.passenger-rating.store', $ride), ['rating' => 1])
        ->assertForbidden()
        ->assertJsonPath('message', $message);

    expect($ride->fresh()->passenger_rating)->toBe($ride->passenger_rating);
})->with([
    'on the way' => [fn () => Ride::factory()->inProgress()->create(), 'You can rate the passenger after the trip.'],
    'rated before' => [fn () => Ride::factory()->completed()->create(['passenger_rating' => 5]), 'You already rated this passenger.'],
]);

it('returns 422 when the stars are missing or out of range', function (array $payload, string $message) {
    $ride = Ride::factory()->completed()->create();

    Sanctum::actingAs($ride->driver);

    $this->postJson(route('api.v1.driver.rides.passenger-rating.store', $ride), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['rating' => $message]);
})->with([
    'missing' => [[], 'Tap the stars to rate the passenger.'],
    'six' => [['rating' => 6], 'The rating is from 1 to 5 stars.'],
]);

it('is only for the driver of the ride', function () {
    $ride = Ride::factory()->completed()->create();

    $this->postJson(route('api.v1.driver.rides.passenger-rating.store', $ride), ['rating' => 5])->assertUnauthorized();

    Sanctum::actingAs(User::factory()->driver()->create());
    $this->postJson(route('api.v1.driver.rides.passenger-rating.store', $ride), ['rating' => 5])->assertNotFound();

    Sanctum::actingAs($ride->passenger);
    $this->postJson(route('api.v1.driver.rides.passenger-rating.store', $ride), ['rating' => 5])->assertForbidden();

    expect($ride->fresh()->passenger_rating)->toBeNull();
});

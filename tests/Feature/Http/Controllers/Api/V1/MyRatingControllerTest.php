<?php

use App\Models\Ride;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('gives the passenger their average and how many ratings got each number of stars', function () {
    $passenger = User::factory()->create();

    foreach ([5, 5, 4, 2] as $stars) {
        Ride::factory()->for($passenger, 'passenger')->completed()->create(['passenger_rating' => $stars]);
    }

    Ride::factory()->for($passenger, 'passenger')->completed()->create(['passenger_rating' => null]);

    Sanctum::actingAs($passenger);

    $this->getJson(route('api.v1.me.rating.show'))
        ->assertOk()
        ->assertExactJson([
            'rating_average' => 4,
            'ratings_count' => 4,
            'stars' => [
                ['stars' => 5, 'count' => 2],
                ['stars' => 4, 'count' => 1],
                ['stars' => 3, 'count' => 0],
                ['stars' => 2, 'count' => 1],
                ['stars' => 1, 'count' => 0],
            ],
        ]);
});

it('has no average before the first rating and leaves out the ratings of other passengers', function () {
    Ride::factory()->completed()->create(['passenger_rating' => 1]);

    Sanctum::actingAs(User::factory()->create());

    $this->getJson(route('api.v1.me.rating.show'))
        ->assertOk()
        ->assertJsonPath('rating_average', null)
        ->assertJsonPath('ratings_count', 0)
        ->assertJsonPath('stars.4', ['stars' => 1, 'count' => 0]);
});

it('is for signed in passengers only', function () {
    $this->getJson(route('api.v1.me.rating.show'))->assertUnauthorized();

    Sanctum::actingAs(User::factory()->driver()->create());

    $this->getJson(route('api.v1.me.rating.show'))->assertForbidden();
});

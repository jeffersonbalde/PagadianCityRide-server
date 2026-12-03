<?php

use App\Models\Ride;
use Illuminate\Console\Scheduling\Schedule;

it('opens only the requests whose chosen driver ran out of time', function () {
    $driver = onlineDriver();
    $late = Ride::factory()->heldFor($driver)->create(['requested_driver_until' => now()->subSecond()]);
    $waiting = Ride::factory()->heldFor($driver)->create();

    $this->artisan('rides:open-unanswered')->expectsOutput('1 ride request(s) opened to all drivers.')->assertSuccessful();

    expect($late->refresh()->requested_driver_until)->toBeNull()
        ->and($late->requested_driver_id)->toBe($driver->id)
        ->and($waiting->refresh()->requested_driver_until)->not->toBeNull();
});

it('is looked at every ten seconds', function () {
    $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains((string) $event->command, 'rides:open-unanswered'));

    expect($event?->repeatSeconds)->toBe(10);
});

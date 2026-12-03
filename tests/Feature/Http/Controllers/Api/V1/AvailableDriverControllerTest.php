<?php

use App\DocumentType;
use App\Models\DriverProfile;
use App\Models\Ride;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

function availableUrl(array $query = []): string
{
    return route('api.v1.drivers.available.index', array_merge(['latitude' => 7.8231, 'longitude' => 123.4402], $query));
}

function availableDriverUrl(User $driver): string
{
    return route('api.v1.drivers.available.show', $driver->driverProfile->publicKey());
}

it('returns 401 without a token', function () {
    $this->getJson(availableUrl())->assertUnauthorized();
});

it('returns 403 for a driver', function () {
    Sanctum::actingAs(User::factory()->driver()->create());

    $this->getJson(availableUrl())->assertForbidden();
});

it('refuses a point outside the Philippines', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson(availableUrl(['latitude' => 51.5]))->assertUnprocessable()->assertJsonValidationErrors('latitude');
});

it('lists the free drivers nearest first, with who they are and how they were rated, but not their phone', function () {
    $far = onlineDriver(7.8300, 123.4402);
    $near = onlineDriver(7.8240, 123.4402);
    $near->update(['name' => 'Ramil Dela Cruz', 'phone' => '+639175550214']);
    $near->driverProfile->update(['tricycle_number' => '#214']);
    Ride::factory()->completed($near)->rated(5)->create();
    Ride::factory()->completed($near)->rated(4)->create();
    Ride::factory()->completed($near)->create();

    Sanctum::actingAs(User::factory()->create());

    $response = $this->getJson(availableUrl())
        ->assertOk()
        ->assertJsonPath('answer_seconds', 90)
        ->assertJsonCount(2, 'drivers')
        ->assertJsonPath('drivers.0.key', $near->driverProfile->publicKey())
        ->assertJsonPath('drivers.0.name', 'Ramil Dela Cruz')
        ->assertJsonPath('drivers.0.tricycle_number', '#214')
        ->assertJsonPath('drivers.0.rating_average', 4.5)
        ->assertJsonPath('drivers.0.reviews_count', 2)
        ->assertJsonPath('drivers.0.completed_trips_count', 3)
        ->assertJsonPath('drivers.1.key', $far->driverProfile->publicKey())
        ->assertJsonPath('drivers.1.rating_average', null);

    expect($response->getContent())->not->toContain('9175550214');
});

it('leaves out drivers who are offline, on a ride or beyond the distance limit', function () {
    config(['rides.search_radius_meters' => 3000]);
    $free = onlineDriver(7.8240, 123.4402);
    onlineDriver(7.9500, 123.4402);
    onlineDriver()->driverProfile->update(['is_online' => false]);
    Ride::factory()->accepted(onlineDriver())->create();

    Sanctum::actingAs(User::factory()->create());

    $this->getJson(availableUrl())
        ->assertOk()
        ->assertJsonCount(1, 'drivers')
        ->assertJsonPath('drivers.0.key', $free->driverProfile->publicKey());
});

it('shows the profile of a free driver with the reviews, without the phone or the full name of a reviewer', function () {
    $driver = onlineDriver();
    $driver->update(['name' => 'Ramil Dela Cruz', 'phone' => '+639175550214']);
    $driver->driverProfile->update(['plate_number' => 'ABC 1234', 'franchise_number' => '0214']);
    $maria = User::factory()->create(['name' => 'Maria Santos']);
    Ride::factory()->completed($driver)->rated(5, 'Very kind and on time.')->create(['passenger_id' => $maria->id]);

    Sanctum::actingAs($maria);

    $response = $this->getJson(availableDriverUrl($driver))
        ->assertOk()
        ->assertJsonPath('name', 'Ramil Dela Cruz')
        ->assertJsonPath('plate_number', 'ABC 1234')
        ->assertJsonPath('franchise_number', '0214')
        ->assertJsonPath('verified', true)
        ->assertJsonPath('trips_together', 1)
        ->assertJsonCount(4, 'documents')
        ->assertJsonPath('reviews.0.review', 'Very kind and on time.')
        ->assertJsonPath('reviews.0.reviewer', 'Maria')
        ->assertJsonMissingPath('phone');

    expect($response->getContent())->not->toContain('9175550214')->not->toContain('Santos');
});

it('has no profile for a driver who is not free anymore', function () {
    $driver = onlineDriver();
    $url = availableDriverUrl($driver);
    Ride::factory()->accepted($driver)->create();

    Sanctum::actingAs(User::factory()->create());

    $this->getJson($url)->assertNotFound();
});

describe('photo', function () {
    it('opens with the signed link and with nothing else', function () {
        Storage::fake();

        $driver = onlineDriver();
        $profile = $driver->driverProfile;
        Storage::put('driver-documents/'.$profile->id.'/face.jpg', 'face');
        $profile->documents()->where('type', DocumentType::Photo)->update(['path' => 'driver-documents/'.$profile->id.'/face.jpg']);

        Sanctum::actingAs(User::factory()->create());

        $url = $this->getJson(availableUrl())->assertOk()->json('drivers.0.photo_url');

        auth()->forgetGuards();

        $this->get($url)->assertOk();
        $this->get(preg_replace('/signature=[^&]+/', 'signature=wrong', $url))->assertForbidden();
        $this->get('/api/v1/drivers/'.$profile->id.'/photo')->assertForbidden();
    });

    it('is closed when the driver is not approved anymore', function () {
        Storage::fake();

        $driver = onlineDriver();
        $url = $driver->driverProfile->load('documents')->publicPhotoUrl();
        $driver->driverProfile->update(['status' => 'rejected']);

        $this->get($url)->assertNotFound();
    });

    it('has no link when the driver has no photo', function () {
        $profile = DriverProfile::factory()->onlineAt()->create();
        $profile->documents()->where('type', DocumentType::Photo)->delete();

        Sanctum::actingAs(User::factory()->create());

        $this->getJson(availableUrl())->assertOk()->assertJsonPath('drivers.0.photo_url', null);
    });
});

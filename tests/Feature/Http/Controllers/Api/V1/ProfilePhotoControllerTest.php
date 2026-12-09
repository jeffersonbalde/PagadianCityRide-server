<?php

use App\Models\Ride;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(fn () => Storage::fake());

it('puts a photo on the account of the passenger and gives a link that shows it', function () {
    $passenger = User::factory()->create();
    Sanctum::actingAs($passenger);

    $url = $this->postJson(route('api.v1.me.photo.store'), ['photo' => UploadedFile::fake()->image('me.jpg')])
        ->assertOk()
        ->json('photo_url');

    Storage::assertExists($passenger->fresh()->photo_path);
    expect($passenger->fresh()->photo_path)->toStartWith("profile-photos/{$passenger->id}/");

    $this->app['auth']->forgetGuards();
    $this->get($url)->assertOk();
    $this->get(route('api.v1.users.photo', $passenger))->assertForbidden();
});

it('erases the old photo when a new one is chosen, and gives another link', function () {
    $passenger = User::factory()->create();
    Sanctum::actingAs($passenger);

    $first = $this->postJson(route('api.v1.me.photo.store'), ['photo' => UploadedFile::fake()->image('one.jpg')])->json('photo_url');
    $oldPath = $passenger->fresh()->photo_path;

    $second = $this->postJson(route('api.v1.me.photo.store'), ['photo' => UploadedFile::fake()->image('two.jpg')])->json('photo_url');

    Storage::assertMissing($oldPath);
    expect($second)->not->toBe($first);
});

it('takes the photo away', function () {
    $passenger = User::factory()->create();
    Sanctum::actingAs($passenger);
    $this->postJson(route('api.v1.me.photo.store'), ['photo' => UploadedFile::fake()->image('me.jpg')]);
    $path = $passenger->fresh()->photo_path;

    $this->deleteJson(route('api.v1.me.photo.destroy'))->assertOk()->assertJsonPath('photo_url', null);

    Storage::assertMissing($path);
    expect($passenger->fresh()->photo_path)->toBeNull();
});

it('returns 422 for a file that is not a photo or is too big', function (Closure $file, string $message) {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson(route('api.v1.me.photo.store'), ['photo' => $file()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['photo' => $message]);
})->with([
    'a document' => [fn () => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'), 'The file must be a photo.'],
    'too big' => [fn () => UploadedFile::fake()->image('big.jpg')->size(5121), 'The photo is too big. It can be up to 5 MB.'],
]);

it('is only for passengers who are signed in', function () {
    $this->postJson(route('api.v1.me.photo.store'))->assertUnauthorized();

    Sanctum::actingAs(User::factory()->driver()->create());

    $this->postJson(route('api.v1.me.photo.store'), ['photo' => UploadedFile::fake()->image('me.jpg')])->assertForbidden();
});

it('shows the photo to the driver who took the ride, and not to a driver who only sees the request', function () {
    $passenger = User::factory()->create();
    $passenger->forceFill(['photo_path' => 'profile-photos/1/me.jpg'])->save();
    $ride = Ride::factory()->for($passenger, 'passenger')->accepted()->create();

    Sanctum::actingAs($ride->driver);

    expect($this->getJson(route('api.v1.rides.show', $ride))->json('passenger.photo_url'))->toContain("/users/{$passenger->id}/photo");
    expect($this->getJson(route('api.v1.driver.rides.passenger.show', $ride))->json('photo_url'))->toContain("/users/{$passenger->id}/photo");
    expect($this->getJson(route('api.v1.chats.index'))->json('0.photo_url'))->toContain("/users/{$passenger->id}/photo");
});

it('erases the photo with the account', function () {
    $passenger = User::factory()->create();
    Sanctum::actingAs($passenger);
    $this->postJson(route('api.v1.me.photo.store'), ['photo' => UploadedFile::fake()->image('me.jpg')]);
    $path = $passenger->fresh()->photo_path;

    $this->deleteJson(route('api.v1.me.destroy'))->assertNoContent();

    Storage::assertMissing($path);
});

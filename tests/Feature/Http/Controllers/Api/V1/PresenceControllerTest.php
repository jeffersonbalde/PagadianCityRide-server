<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('says that the person is using the app', function () {
    $user = User::factory()->create();

    Sanctum::actingAs($user);

    $this->postJson(route('api.v1.presence.store'))->assertNoContent();

    expect($user->refresh()->last_seen_at)->not->toBeNull();
});

it('needs a sign in', function () {
    $this->postJson(route('api.v1.presence.store'))->assertUnauthorized();
});

it('remembers any call of a signed in person, not only the one that says so', function () {
    $user = User::factory()->create();

    Sanctum::actingAs($user);

    $this->getJson(route('api.v1.chats.index'))->assertOk();

    expect($user->refresh()->last_seen_at)->not->toBeNull();
});

it('writes the moment at most once a minute for each person', function () {
    $this->travelTo(now()->setTime(8, 0));
    $user = User::factory()->create();

    Sanctum::actingAs($user);

    $this->postJson(route('api.v1.presence.store'))->assertNoContent();
    $first = $user->refresh()->last_seen_at;

    $this->travel(30)->seconds();
    $this->postJson(route('api.v1.presence.store'))->assertNoContent();

    expect($user->refresh()->last_seen_at->equalTo($first))->toBeTrue();

    $this->travel(40)->seconds();
    $this->postJson(route('api.v1.presence.store'))->assertNoContent();

    expect($user->refresh()->last_seen_at->greaterThan($first))->toBeTrue();
});

it('records nobody who is not signed in', function () {
    User::factory()->create();

    $this->postJson(route('api.v1.presence.store'))->assertUnauthorized();

    expect(User::whereNotNull('last_seen_at')->count())->toBe(0);
});

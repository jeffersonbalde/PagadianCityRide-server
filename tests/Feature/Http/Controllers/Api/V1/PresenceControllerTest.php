<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('shows the person as active while the app says that it is open', function () {
    $user = User::factory()->create();

    Sanctum::actingAs($user);

    $this->postJson(route('api.v1.presence.store'))->assertNoContent();

    expect($user->refresh()->isActiveNow())->toBeTrue();
});

it('shows the person as offline soon after the app stops saying so', function () {
    $this->freezeTime();
    $user = User::factory()->create();

    Sanctum::actingAs($user);
    $this->postJson(route('api.v1.presence.store'))->assertNoContent();

    $this->travel(User::ACTIVE_SECONDS - 1)->seconds();
    expect($user->refresh()->isActiveNow())->toBeTrue();

    $this->travel(2)->seconds();
    expect($user->refresh()->isActiveNow())->toBeFalse();
});

it('shows the person as offline at once when they leave the app, and keeps the time they left', function () {
    $this->freezeSecond();
    $user = User::factory()->create();

    Sanctum::actingAs($user);
    $this->postJson(route('api.v1.presence.store'))->assertNoContent();
    $this->travel(10)->seconds();

    $this->deleteJson(route('api.v1.presence.destroy'))->assertNoContent();

    $user->refresh();

    expect($user->isActiveNow())->toBeFalse();
    expect($user->last_seen_at->equalTo(now()))->toBeTrue();
});

it('shows the person as active again when they come back', function () {
    $user = User::factory()->create();

    Sanctum::actingAs($user);
    $this->deleteJson(route('api.v1.presence.destroy'))->assertNoContent();
    $this->postJson(route('api.v1.presence.store'))->assertNoContent();

    expect($user->refresh()->isActiveNow())->toBeTrue();
});

it('does not count other calls, which an app in the background also makes', function () {
    $user = User::factory()->create();

    Sanctum::actingAs($user);

    $this->getJson(route('api.v1.chats.index'))->assertOk();

    expect($user->refresh()->last_seen_at)->toBeNull();
});

it('needs a sign in', function (string $method, string $route) {
    $this->json($method, route($route))->assertUnauthorized();
})->with([
    'open' => ['POST', 'api.v1.presence.store'],
    'left' => ['DELETE', 'api.v1.presence.destroy'],
]);

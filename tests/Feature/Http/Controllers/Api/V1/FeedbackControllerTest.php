<?php

use App\Models\AppFeedback;
use App\Models\User;
use App\UserRole;
use Laravel\Sanctum\Sanctum;

describe('store', function () {
    it('keeps the feedback of a passenger or a driver', function (UserRole $role) {
        $user = User::factory()->create(['role' => $role]);

        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.feedback.store'), ['message' => 'Please add a dark mode.', 'platform' => 'ios', 'app_version' => '1.1.0 (12)'])
            ->assertCreated()
            ->assertJsonPath('message', 'Thank you for your feedback.');

        $feedback = AppFeedback::sole();

        expect($feedback->user_id)->toBe($user->id);
        expect($feedback->message)->toBe('Please add a dark mode.');
        expect($feedback->platform)->toBe('ios');
        expect($feedback->app_version)->toBe('1.1.0 (12)');
    })->with([
        'passenger' => UserRole::Passenger,
        'driver' => UserRole::Driver,
    ]);

    it('does not need to know the phone or the version', function () {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson(route('api.v1.feedback.store'), ['message' => 'Nice app.'])->assertCreated();

        expect(AppFeedback::sole()->platform)->toBeNull();
    });

    it('rejects a bad value', function (array $input, string $field) {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson(route('api.v1.feedback.store'), ['message' => 'Nice app.', ...$input])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        expect(AppFeedback::count())->toBe(0);
    })->with([
        'no message' => [['message' => null], 'message'],
        'only spaces' => [['message' => '   '], 'message'],
        'too long' => [['message' => str_repeat('a', 1001)], 'message'],
        'unknown phone' => [['platform' => 'nokia'], 'platform'],
        'long version' => [['app_version' => str_repeat('1', 31)], 'app_version'],
    ]);

    it('stops a person who sends too many at once', function () {
        Sanctum::actingAs(User::factory()->create());

        foreach (range(1, 5) as $number) {
            $this->postJson(route('api.v1.feedback.store'), ['message' => "Message {$number}"])->assertCreated();
        }

        $this->postJson(route('api.v1.feedback.store'), ['message' => 'One more'])->assertTooManyRequests();
    });

    it('is not for admins', function () {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson(route('api.v1.feedback.store'), ['message' => 'Hello'])->assertForbidden();
    });

    it('needs a signed in person', function () {
        $this->postJson(route('api.v1.feedback.store'), ['message' => 'Hello'])->assertUnauthorized();
    });
});

it('is erased with the account of the person who wrote it', function () {
    $feedback = AppFeedback::factory()->create();
    $other = AppFeedback::factory()->create();

    Sanctum::actingAs($feedback->user);

    $this->deleteJson(route('api.v1.me.destroy'))->assertSuccessful();

    expect(AppFeedback::pluck('id')->all())->toBe([$other->id]);
});

<?php

use App\Filament\Pages\EditProfile;
use App\Filament\Pages\Login;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
});

it('turns the admin account into a username and password, without the email and number', function () {
    $admin = User::factory()->admin()->create(['email' => 'owner@example.com', 'phone' => '+639171234567']);
    $admin->createToken('phone');
    $this->actingAs($admin);

    Livewire::test(EditProfile::class)
        ->fillForm([
            'email' => 'admin',
            'password' => 'tricycle-2026',
            'passwordConfirmation' => 'tricycle-2026',
            'currentPassword' => 'password',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($admin->refresh())
        ->email->toBe('admin')
        ->name->toBe('Admin')
        ->phone->toBeNull()
        ->and($admin->tokens()->count())->toBe(0);

    auth()->logout();

    Livewire::test(Login::class)
        ->fillForm(['email' => 'admin', 'password' => 'tricycle-2026'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($admin);
});

it('changes nothing without the current password', function () {
    $admin = User::factory()->admin()->create(['email' => 'owner@example.com']);
    $this->actingAs($admin);

    Livewire::test(EditProfile::class)
        ->fillForm(['email' => 'admin', 'currentPassword' => 'not-the-password'])
        ->call('save')
        ->assertHasFormErrors(['currentPassword']);

    expect($admin->refresh()->email)->toBe('owner@example.com');
});

it('refuses a username that cannot be used', function (string $username) {
    User::factory()->admin()->create(['email' => 'taken']);
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(EditProfile::class)
        ->fillForm(['email' => $username, 'currentPassword' => 'password'])
        ->call('save')
        ->assertHasFormErrors(['email']);
})->with([
    'someone else has it' => 'taken',
    'an email address' => 'owner@example.com',
    'too short' => 'ab',
]);

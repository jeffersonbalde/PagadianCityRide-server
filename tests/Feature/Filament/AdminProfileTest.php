<?php

use App\Filament\Pages\EditProfile;
use App\Filament\Pages\Login;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
});

it('changes the password and keeps the username', function () {
    $admin = User::factory()->admin()->create(['email' => 'admin']);
    $this->actingAs($admin);

    Livewire::test(EditProfile::class)
        ->fillForm([
            'email' => 'someone-else',
            'password' => 'tricycle-2026',
            'passwordConfirmation' => 'tricycle-2026',
            'currentPassword' => 'password',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($admin->refresh()->email)->toBe('admin');

    auth()->logout();

    Livewire::test(Login::class)
        ->fillForm(['email' => 'admin', 'password' => 'tricycle-2026'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($admin);
});

it('keeps the old password without the right current one', function () {
    $admin = User::factory()->admin()->create(['email' => 'admin']);
    $oldHash = $admin->password;
    $this->actingAs($admin);

    Livewire::test(EditProfile::class)
        ->fillForm([
            'password' => 'tricycle-2026',
            'passwordConfirmation' => 'tricycle-2026',
            'currentPassword' => 'not-the-password',
        ])
        ->call('save')
        ->assertHasFormErrors(['currentPassword']);

    expect($admin->refresh()->password)->toBe($oldHash);
});

it('gives the only admin the username "admin" and keeps their password', function () {
    $admin = User::factory()->admin()->create(['email' => 'owner@example.com', 'phone' => '+639171234567']);
    $admin->createToken('phone');
    $passenger = User::factory()->create(['email' => 'rider@example.com']);
    $oldHash = $admin->password;

    (require database_path('migrations/2026_12_11_044731_give_the_admin_account_a_username.php'))->up();

    expect($admin->refresh())
        ->email->toBe('admin')
        ->name->toBe('Admin')
        ->phone->toBeNull()
        ->password->toBe($oldHash)
        ->and($admin->tokens()->count())->toBe(0)
        ->and($passenger->refresh()->email)->toBe('rider@example.com');
});

it('renames nobody when there is more than one admin', function () {
    $admins = User::factory()->admin()->count(2)->create();

    (require database_path('migrations/2026_12_11_044731_give_the_admin_account_a_username.php'))->up();

    expect(User::where('email', 'admin')->exists())->toBeFalse()
        ->and($admins->first()->refresh()->phone)->not->toBeNull();
});

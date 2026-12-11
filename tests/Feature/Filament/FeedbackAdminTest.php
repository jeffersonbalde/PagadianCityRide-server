<?php

use App\Filament\Resources\FeedbackResource\Pages\ListFeedback;
use App\Models\AppFeedback;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->admin()->create());
});

it('lists the feedback with the newest first', function () {
    $older = AppFeedback::factory()->create(['created_at' => now()->subDay()]);
    $newer = AppFeedback::factory()->create();

    Livewire::test(ListFeedback::class)->assertCanSeeTableRecords([$newer, $older], inOrder: true);
});

it('shows what was written, who wrote it and from which phone', function () {
    $feedback = AppFeedback::factory()->create(['message' => 'The map is very helpful.', 'platform' => 'ios', 'app_version' => '1.1.0']);

    $this->get(route('filament.admin.resources.feedback.index'))
        ->assertOk()
        ->assertSee('The map is very helpful.')
        ->assertSee($feedback->user->name)
        ->assertSee('iPhone')
        ->assertSee('Version 1.1.0');
});

it('shows feedback that does not say which phone it came from', function () {
    AppFeedback::factory()->create(['message' => 'Nice app.', 'platform' => null, 'app_version' => null]);

    $this->get(route('filament.admin.resources.feedback.index'))
        ->assertOk()
        ->assertSee('Nice app.')
        ->assertSee('Unknown');
});

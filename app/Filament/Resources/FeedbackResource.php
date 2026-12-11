<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\ReadOnlyForAdmins;
use App\Filament\Resources\FeedbackResource\Pages\ListFeedback;
use App\Models\AppFeedback;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * What passengers and drivers wrote about the app, newest first. An admin only reads it.
 */
class FeedbackResource extends Resource
{
    use ReadOnlyForAdmins;

    protected static ?string $model = AppFeedback::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    protected static ?string $navigationLabel = 'Feedback';

    protected static ?string $modelLabel = 'feedback';

    protected static ?string $pluralModelLabel = 'feedback';

    protected static ?string $slug = 'feedback';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('user');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('message')->label('Feedback')->wrap()->searchable(),
                TextColumn::make('user.name')->label('From')->description(fn (AppFeedback $record): string => $record->user->role->value)->searchable(),
                TextColumn::make('platform')
                    ->label('Phone')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'android' => 'Android',
                        'ios' => 'iPhone',
                        default => 'Web',
                    })
                    ->description(fn (AppFeedback $record): ?string => $record->app_version === null ? null : 'Version '.$record->app_version)
                    ->placeholder('Unknown'),
                TextColumn::make('created_at')->label('Sent')->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No feedback yet')
            ->emptyStateDescription('What passengers and drivers write in the app shows up here.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFeedback::route('/'),
        ];
    }
}

<?php

namespace App\Filament\Pages;

use App\Models\User;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Where an admin chooses the username and password of the admin website. The admin account keeps no email address
 * and no mobile number, so the person's own email and number are free for their account in the app.
 */
class EditProfile extends BaseEditProfile
{
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
            $this->getPasswordConfirmationFormComponent(),
            $this->getCurrentPasswordFormComponent(),
        ]);
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Username')
            ->helperText('Saving removes the email address and mobile number from this admin account, and signs it out of the phone app.')
            ->required()
            ->alphaDash()
            ->minLength(3)
            ->maxLength(255)
            ->unique(ignoreRecord: true)
            ->autocomplete('username')
            ->live(debounce: 500);
    }

    /**
     * @param  User  $record
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, #[SensitiveParameter] array $data): Model
    {
        $record->forceFill([
            ...$data,
            'name' => Str::ucfirst($data['email']),
            'phone' => null,
            'phone_verified_at' => null,
            'email_verified_at' => null,
        ])->save();

        // The phones that were signed in with the old email or number are not this account any more.
        $record->tokens()->delete();
        $record->deviceTokens()->delete();

        return $record;
    }
}

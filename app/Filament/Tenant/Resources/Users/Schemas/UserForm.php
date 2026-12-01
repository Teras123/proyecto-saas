<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\Users\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    // The owner's email is synced to Stripe, which rejects some
                    // emails that the plain email rule accepts (e.g. john@gmailcom)
                    ->rule('email:strict')
                    ->unique()
                    ->required()
                    ->dehydrateStateUsing(fn (string $state): string => strtolower($state)),
                TextInput::make('password')
                    ->password()
                    ->required(),
                TextInput::make('password_confirmation')
                    ->label('Confirm password')
                    ->password()
                    ->required(),
            ]);
    }
}

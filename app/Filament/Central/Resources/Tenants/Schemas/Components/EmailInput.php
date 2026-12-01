<?php

declare(strict_types=1);

namespace App\Filament\Central\Resources\Tenants\Schemas\Components;

use Filament\Forms\Components\TextInput;

class EmailInput
{
    public static function make(): TextInput
    {
        return TextInput::make('email')
            ->label('Email')
            ->placeholder('email@example.com')
            ->email()
            // Stripe rejects some emails that the plain email rule accepts (e.g. john@gmailcom)
            ->rule('email:strict')
            ->required()
            ->maxLength(255)
            ->unique('tenants', 'email');
    }
}

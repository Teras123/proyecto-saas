<?php

declare(strict_types=1);

namespace App\Filament\Central\Resources\Tenants\Actions;

use App\Models\Central\Tenant;
use Filament\Actions\Action;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Notifications\Notification;

class SaveTenantInfoAction
{
    public static function make(): Action
    {
        return Action::make('save_info')
            ->label('Save')
            ->color('primary')
            ->action(function (Tenant $record, Get $get, Component $schemaComponent): void {
                // The fields aren't validated automatically, since the edit page has no form-wide save
                $schemaComponent->getContainer()->validate();

                $record->update([
                    'company' => $get('company'),
                    'email' => strtolower($get('email')),
                ]);

                Notification::make()
                    ->success()
                    ->title('Tenant information updated')
                    ->send();
            });
    }
}

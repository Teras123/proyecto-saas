<?php

declare(strict_types=1);

namespace App\Filament\Central\Resources\Tenants\Actions;

use App\BillingManager;
use App\Models\Central\Tenant;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Arr;

class SaveBillingAddressAction
{
    public static function make(): Action
    {
        return Action::make('save_billing_address')
            ->label('Save')
            ->color('primary')
            ->disabled(fn (Tenant $record): bool => ! BillingManager::tenantCanUseStripe($record))
            ->action(function (Tenant $record, Get $get, Component $schemaComponent): void {
                // The fields aren't validated automatically, since the edit page has no form-wide save
                $schemaComponent->getContainer()->validate();

                // Get only the billing address fields we need from the form state
                $data = Arr::only($get(), array_keys(BillingManager::billingAddressValidationRules()));

                BillingManager::updateAddress($record, $data);

                Notification::make()
                    ->success()
                    ->title('Billing address updated')
                    ->send();
            });
    }
}

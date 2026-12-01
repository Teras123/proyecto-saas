<?php

declare(strict_types=1);

namespace App\Filament\Central\Resources\Tenants\Actions;

use App\BillingManager;
use App\Models\Central\Tenant;
use Filament\Actions\Action;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Notifications\Notification;

class UpdateCreditBalanceAction
{
    public static function make(): Action
    {
        return Action::make('adjust_credit_balance')
            ->label('Update')
            ->color('primary')
            ->disabled(fn (Tenant $record): bool => ! BillingManager::tenantCanUseStripe($record))
            ->action(function (Tenant $record, Get $get, Set $set, Component $schemaComponent): void {
                // The fields aren't validated automatically, since the edit page has no form-wide save
                $schemaComponent->getContainer()->validate();

                BillingManager::adjustCredit($record, (float) $get('credit_balance_adjustment'));

                $set('credit_balance_adjustment', null);
                $set('current_balance_display', $record->getCreditBalance(returnFormatted: true));

                Notification::make()
                    ->success()
                    ->title('Credit balance updated')
                    ->send();
            });
    }
}

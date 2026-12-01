<?php

declare(strict_types=1);

namespace App\Filament\Central\Resources\Tenants\Schemas\Components;

use App\BillingManager;
use App\Filament\Central\Resources\Tenants\Actions\SaveBillingAddressAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;

class BillingAddressSection
{
    public static function make(): Section
    {
        $rules = BillingManager::billingAddressValidationRules();

        return Section::make('Billing Address')
            ->schema([
                Grid::make(2)
                    ->schema([
                        TextInput::make('line1')
                            ->rules($rules['line1'])
                            ->label('Address Line 1')
                            ->placeholder('123 Laravel Street'),
                        TextInput::make('line2')
                            ->rules($rules['line2'])
                            ->label('Address Line 2')
                            ->placeholder('Apartment B'),
                    ]),
                Grid::make(2)
                    ->schema([
                        TextInput::make('city')
                            ->rules($rules['city'])
                            ->label('City')
                            ->placeholder('San Francisco'),
                        TextInput::make('postal_code')
                            ->rules($rules['postal_code'])
                            ->label('Postal code')
                            ->placeholder('12345'),
                    ]),
                Grid::make(2)
                    ->schema([
                        Select::make('country')
                            ->rules($rules['country'])
                            ->label('Country')
                            ->options(config('saas.countries'))
                            ->placeholder('Select a country'),
                        TextInput::make('state')
                            ->rules($rules['state'])
                            ->label('State')
                            ->placeholder('California'),
                    ]),

                Actions::make([
                    SaveBillingAddressAction::make(),
                ])->key('billing_address_actions'),
            ])
            ->columnSpanFull();
    }
}

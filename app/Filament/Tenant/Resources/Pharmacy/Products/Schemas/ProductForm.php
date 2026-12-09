<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\Pharmacy\Products\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Producto')
                    ->columns(2)
                    ->schema([
                        TextInput::make('sku')
                            ->label('SKU')
                            ->required()
                            ->maxLength(64)
                            ->unique(ignoreRecord: true),
                        TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('active_ingredient')
                            ->label('Principio activo')
                            ->maxLength(255),
                        TextInput::make('dosage_form')
                            ->label('Forma farmacéutica')
                            ->maxLength(100),
                        TextInput::make('concentration')
                            ->label('Concentración')
                            ->maxLength(100),
                        TextInput::make('unit')
                            ->label('Unidad')
                            ->required()
                            ->default('unidad')
                            ->maxLength(32),
                    ]),
                Section::make('Inventario y venta')
                    ->columns(2)
                    ->schema([
                        TextInput::make('min_stock')
                            ->label('Stock mínimo')
                            ->required()
                            ->integer()
                            ->minValue(0)
                            ->default(0),
                        TextInput::make('sale_price')
                            ->label('Precio de venta')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->default(0),
                        Toggle::make('requires_prescription')
                            ->label('Requiere receta'),
                        Toggle::make('is_active')
                            ->label('Activo')
                            ->default(true),
                    ]),
            ]);
    }
}

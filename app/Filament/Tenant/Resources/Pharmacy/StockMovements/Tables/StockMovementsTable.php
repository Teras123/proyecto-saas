<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\Pharmacy\StockMovements\Tables;

use App\Enums\Tenant\Pharmacy\StockMovementType;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StockMovementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('product.name')
                    ->label('Producto')
                    ->searchable(),
                TextColumn::make('batch.batch_number')
                    ->label('Lote')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (StockMovementType $state): string => $state->label())
                    ->color(fn (StockMovementType $state): string => $state->color()),
                TextColumn::make('quantity')
                    ->label('Cantidad')
                    ->numeric(),
                TextColumn::make('balance_after')
                    ->label('Saldo del lote')
                    ->numeric(),
                TextColumn::make('user.name')
                    ->label('Usuario')
                    ->placeholder('—'),
                TextColumn::make('reason')
                    ->label('Motivo')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipo')
                    ->options(StockMovementType::options()),
                SelectFilter::make('product')
                    ->label('Producto')
                    ->relationship('product', 'name')
                    ->searchable(),
            ]);
    }
}

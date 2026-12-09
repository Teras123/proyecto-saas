<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\Pharmacy\Products\Tables;

use App\Models\Tenant\Pharmacy\Product;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('active_ingredient')
                    ->label('Principio activo')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('batches_sum_quantity')
                    ->label('Stock')
                    ->sum('batches', 'quantity')
                    ->numeric()
                    ->sortable()
                    ->badge()
                    ->color(fn (Product $record): string => $record->isLowStock() ? 'danger' : 'success'),
                TextColumn::make('min_stock')
                    ->label('Mínimo')
                    ->numeric()
                    ->toggleable(),
                TextColumn::make('sale_price')
                    ->label('Precio')
                    ->money()
                    ->sortable(),
                IconColumn::make('requires_prescription')
                    ->label('Receta')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->filters([
                Filter::make('low_stock')
                    ->label('Stock bajo')
                    ->query(fn (Builder $query): Builder => $query->whereIn(
                        'pharmacy_products.id',
                        Product::query()->lowStock()->select('pharmacy_products.id'),
                    )),
                TernaryFilter::make('is_active')
                    ->label('Activo'),
                TernaryFilter::make('requires_prescription')
                    ->label('Requiere receta'),
            ])
            ->recordActions([
                EditAction::make(),
                // Products with inventory history are kept for traceability, deactivate them instead
                DeleteAction::make()
                    ->hidden(fn (Product $record): bool => $record->batches()->exists()),
            ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\Pharmacy\StockMovements;

use App\Filament\Tenant\Resources\Pharmacy\StockMovements\Pages\ListStockMovements;
use App\Filament\Tenant\Resources\Pharmacy\StockMovements\Tables\StockMovementsTable;
use App\Models\Tenant\Pharmacy\StockMovement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Read-only inventory ledger. Movements are created from the product's lots (BatchesRelationManager).
 */
class StockMovementResource extends Resource
{
    protected static ?string $model = StockMovement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Farmacia';

    protected static ?string $modelLabel = 'movimiento';

    protected static ?string $pluralModelLabel = 'kardex';

    protected static ?string $slug = 'pharmacy/stock-movements';

    public static function table(Table $table): Table
    {
        return StockMovementsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockMovements::route('/'),
        ];
    }
}

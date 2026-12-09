<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\Pharmacy\StockMovements\Pages;

use App\Filament\Tenant\Resources\Pharmacy\StockMovements\StockMovementResource;
use Filament\Resources\Pages\ListRecords;

class ListStockMovements extends ListRecords
{
    protected static string $resource = StockMovementResource::class;
}

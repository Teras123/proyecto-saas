<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\Pharmacy\Products\Pages;

use App\Filament\Tenant\Resources\Pharmacy\Products\ProductResource;
use App\Models\Tenant\Pharmacy\Product;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->hidden(fn (Product $record): bool => $record->batches()->exists()),
        ];
    }
}

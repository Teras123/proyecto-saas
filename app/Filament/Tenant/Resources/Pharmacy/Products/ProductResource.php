<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\Pharmacy\Products;

use App\Filament\Tenant\Resources\Pharmacy\Products\Pages\CreateProduct;
use App\Filament\Tenant\Resources\Pharmacy\Products\Pages\EditProduct;
use App\Filament\Tenant\Resources\Pharmacy\Products\Pages\ListProducts;
use App\Filament\Tenant\Resources\Pharmacy\Products\RelationManagers\BatchesRelationManager;
use App\Filament\Tenant\Resources\Pharmacy\Products\Schemas\ProductForm;
use App\Filament\Tenant\Resources\Pharmacy\Products\Tables\ProductsTable;
use App\Models\Tenant\Pharmacy\Product;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|UnitEnum|null $navigationGroup = 'Farmacia';

    protected static ?string $modelLabel = 'producto';

    protected static ?string $pluralModelLabel = 'productos';

    protected static ?string $slug = 'pharmacy/products';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return ProductForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            BatchesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}

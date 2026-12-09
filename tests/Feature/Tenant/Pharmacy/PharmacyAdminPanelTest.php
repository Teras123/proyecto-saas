<?php

declare(strict_types=1);

use App\Actions\Tenant\Pharmacy\ReceiveBatch;
use App\Enums\Tenant\Pharmacy\StockMovementType;
use App\Filament\Tenant\Resources\Pharmacy\Products\Pages\CreateProduct;
use App\Filament\Tenant\Resources\Pharmacy\Products\Pages\EditProduct;
use App\Filament\Tenant\Resources\Pharmacy\Products\Pages\ListProducts;
use App\Filament\Tenant\Resources\Pharmacy\Products\RelationManagers\BatchesRelationManager;
use App\Filament\Tenant\Resources\Pharmacy\StockMovements\Pages\ListStockMovements;
use App\Models\Tenant\Pharmacy\Product;
use App\Models\Tenant\Pharmacy\StockMovement;
use App\Models\Tenant\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

test('only the owner can access the pharmacy screens', function () {
    $this->actingAs(tenant()->getAdmin())
        ->get(ListProducts::getUrl())
        ->assertSuccessful();

    $this->actingAs(User::factory()->create())
        ->get(ListProducts::getUrl())
        ->assertForbidden();
});

test('products can be created', function () {
    Livewire::test(CreateProduct::class)
        ->fillForm([
            'sku' => 'PARA-500',
            'name' => 'Paracetamol 500 mg',
            'active_ingredient' => 'Paracetamol',
            'unit' => 'tableta',
            'min_stock' => 20,
            'sale_price' => '1.50',
            'requires_prescription' => false,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $product = Product::where('sku', 'PARA-500')->sole();

    expect($product->name)->toBe('Paracetamol 500 mg')
        ->and($product->min_stock)->toBe(20)
        ->and($product->sale_price)->toBe('1.50');
});

test('product sku must be unique', function () {
    Product::factory()->create(['sku' => 'DUP-1']);

    Livewire::test(CreateProduct::class)
        ->fillForm(['sku' => 'DUP-1', 'name' => 'Otro', 'unit' => 'unidad', 'min_stock' => 0, 'sale_price' => 0])
        ->call('create')
        ->assertHasFormErrors(['sku' => 'unique']);
});

test('products are listed and can be filtered by low stock', function () {
    $low = Product::factory()->create(['min_stock' => 10]);
    $ok = Product::factory()->create(['min_stock' => 1]);
    app(ReceiveBatch::class)($ok, 'L-1', now()->addYear(), 50);

    Livewire::test(ListProducts::class)
        ->assertCanSeeTableRecords([$low, $ok])
        ->filterTable('low_stock')
        ->assertCanSeeTableRecords([$low])
        ->assertCanNotSeeTableRecords([$ok]);
});

test('products with inventory history can not be deleted', function () {
    $empty = Product::factory()->create();
    $stocked = Product::factory()->create();
    app(ReceiveBatch::class)($stocked, 'L-1', now()->addYear(), 5);

    Livewire::test(ListProducts::class)
        ->assertActionHidden(TestAction::make('delete')->table($stocked))
        ->callAction(TestAction::make('delete')->table($empty));

    expect(Product::find($empty->id))->toBeNull()
        ->and(Product::find($stocked->id))->not->toBeNull();
});

test('batches can be received from the product page', function () {
    $product = Product::factory()->create();

    Livewire::test(BatchesRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class])
        ->callAction(TestAction::make('create')->table(), [
            'batch_number' => 'L-2027',
            'expires_at' => now()->addYear()->toDateString(),
            'quantity' => 40,
            'unit_cost' => '0.80',
        ])
        ->assertHasNoFormErrors();

    expect($product->stock())->toBe(40)
        ->and($product->movements()->sole()->type)->toBe(StockMovementType::Entry);
});

test('stock movements can be registered on a batch and over-withdrawals are rejected', function () {
    $product = Product::factory()->create();
    $batch = app(ReceiveBatch::class)($product, 'L-1', now()->addYear(), 10);

    $component = Livewire::test(BatchesRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class]);

    $component->callAction(TestAction::make('registerMovement')->table($batch), [
        'type' => StockMovementType::Exit->value,
        'quantity' => 4,
        'reason' => 'Dispensación',
    ])->assertHasNoFormErrors();

    expect($batch->refresh()->quantity)->toBe(6);

    $component->callAction(TestAction::make('registerMovement')->table($batch), [
        'type' => StockMovementType::Exit->value,
        'quantity' => 100,
    ]);

    expect($batch->refresh()->quantity)->toBe(6)
        ->and(StockMovement::count())->toBe(2);
});

test('the stock ledger lists movements and is read-only', function () {
    $batch = app(ReceiveBatch::class)(Product::factory()->create(), 'L-1', now()->addYear(), 10);

    Livewire::test(ListStockMovements::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords($batch->movements);

    expect(ListStockMovements::getResource()::canCreate())->toBeFalse();
});

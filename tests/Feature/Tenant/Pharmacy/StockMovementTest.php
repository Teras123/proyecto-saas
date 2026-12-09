<?php

declare(strict_types=1);

use App\Actions\Tenant\Pharmacy\ReceiveBatch;
use App\Actions\Tenant\Pharmacy\RegisterStockMovement;
use App\Enums\Tenant\Pharmacy\StockMovementType;
use App\Exceptions\Tenant\Pharmacy\InsufficientStockException;
use App\Models\Central\Tenant;
use App\Models\Tenant\Pharmacy\Batch;
use App\Models\Tenant\Pharmacy\Product;
use App\Models\Tenant\Pharmacy\StockMovement;

test('pharmacy models use the tenant connection', function () {
    expect((new Product)->getConnectionName())->toBe('tenant')
        ->and((new Batch)->getConnectionName())->toBe('tenant')
        ->and((new StockMovement)->getConnectionName())->toBe('tenant');
});

test('receiving a batch records the initial stock as an entry', function () {
    $owner = tenant()->getAdmin();
    $product = Product::factory()->create();

    $batch = app(ReceiveBatch::class)($product, 'L-001', now()->addYear(), 50, '2.50', $owner);

    expect($batch->refresh()->quantity)->toBe(50)
        ->and($product->stock())->toBe(50);

    $movement = $batch->movements()->sole();

    expect($movement->type)->toBe(StockMovementType::Entry)
        ->and($movement->quantity)->toBe(50)
        ->and($movement->balance_after)->toBe(50)
        ->and($movement->user_id)->toBe($owner->id);
});

test('exits and adjustments update the batch and the ledger', function () {
    $product = Product::factory()->create();
    $batch = app(ReceiveBatch::class)($product, 'L-001', now()->addYear(), 20);
    $register = app(RegisterStockMovement::class);

    $register($batch, StockMovementType::Exit, 5, 'Venta');
    $register($batch, StockMovementType::Adjustment, -3, 'Conteo físico');

    expect($batch->quantity)->toBe(12)
        ->and($batch->refresh()->quantity)->toBe(12)
        ->and($product->movements()->orderBy('id')->pluck('quantity')->all())->toBe([20, -5, -3])
        ->and($product->movements()->orderByDesc('id')->value('balance_after'))->toBe(12);
});

test('stock can not go below zero', function () {
    $product = Product::factory()->create();
    $batch = app(ReceiveBatch::class)($product, 'L-001', now()->addYear(), 3);

    expect(fn () => app(RegisterStockMovement::class)($batch, StockMovementType::Exit, 4))
        ->toThrow(InsufficientStockException::class);

    expect($batch->refresh()->quantity)->toBe(3)
        ->and($batch->movements()->count())->toBe(1);
});

test('invalid quantities are rejected', function (StockMovementType $type, int $quantity) {
    $batch = app(ReceiveBatch::class)(Product::factory()->create(), 'L-001', now()->addYear(), 10);

    expect(fn () => app(RegisterStockMovement::class)($batch, $type, $quantity))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'zero entry' => [StockMovementType::Entry, 0],
    'negative exit' => [StockMovementType::Exit, -1],
    'zero adjustment' => [StockMovementType::Adjustment, 0],
]);

test('low stock and expiring batches are detected', function () {
    $low = Product::factory()->create(['min_stock' => 10]);
    $ok = Product::factory()->create(['min_stock' => 10]);
    $receive = app(ReceiveBatch::class);

    $receive($low, 'L-LOW', now()->addYear(), 5);
    $expiring = $receive($ok, 'L-SOON', now()->addDays(10), 30);
    $receive($ok, 'L-LATER', now()->addYear(), 30);

    expect(Product::lowStock()->pluck('id')->all())->toBe([$low->id])
        ->and(Batch::expiringWithin(30)->pluck('id')->all())->toBe([$expiring->id]);
});

test('pharmacy data is isolated between tenants', function () {
    Product::factory()->create(['sku' => 'ONLY-IN-TESTING-TENANT']);

    $other = $this->createTenant();

    $other->run(function () {
        expect(Product::count())->toBe(0);
    });

    expect(Product::where('sku', 'ONLY-IN-TESTING-TENANT')->exists())->toBeTrue();
    expect(Tenant::count())->toBeGreaterThanOrEqual(2);
});

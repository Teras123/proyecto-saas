<?php

declare(strict_types=1);

namespace App\Actions\Tenant\Pharmacy;

use App\Enums\Tenant\Pharmacy\StockMovementType;
use App\Models\Tenant\Pharmacy\Batch;
use App\Models\Tenant\Pharmacy\Product;
use App\Models\Tenant\User;
use Carbon\CarbonInterface;

/**
 * Registers a new lot of a product and its initial stock as an entry movement.
 */
class ReceiveBatch
{
    public function __construct(
        private readonly RegisterStockMovement $registerStockMovement,
    ) {}

    public function __invoke(
        Product $product,
        string $batchNumber,
        CarbonInterface|string $expiresAt,
        int $quantity,
        string $unitCost = '0',
        ?User $user = null,
    ): Batch {
        return $product->getConnection()->transaction(function () use ($product, $batchNumber, $expiresAt, $quantity, $unitCost, $user): Batch {
            $batch = $product->batches()->create([
                'batch_number' => $batchNumber,
                'expires_at' => $expiresAt,
                'unit_cost' => $unitCost,
            ]);

            if ($quantity > 0) {
                ($this->registerStockMovement)($batch, StockMovementType::Entry, $quantity, 'Recepción de lote', $user);
            }

            return $batch;
        });
    }
}

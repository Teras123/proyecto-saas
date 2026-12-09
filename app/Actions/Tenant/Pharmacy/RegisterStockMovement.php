<?php

declare(strict_types=1);

namespace App\Actions\Tenant\Pharmacy;

use App\Enums\Tenant\Pharmacy\StockMovementType;
use App\Exceptions\Tenant\Pharmacy\InsufficientStockException;
use App\Models\Tenant\Pharmacy\Batch;
use App\Models\Tenant\Pharmacy\StockMovement;
use App\Models\Tenant\User;
use InvalidArgumentException;

/**
 * The only way to change a lot's stock: updates the lot's quantity and records the movement atomically.
 */
class RegisterStockMovement
{
    /**
     * @param  int  $quantity  Positive for entries and exits, the signed delta for adjustments.
     *
     * @throws InsufficientStockException
     */
    public function __invoke(
        Batch $batch,
        StockMovementType $type,
        int $quantity,
        ?string $reason = null,
        ?User $user = null,
    ): StockMovement {
        if ($type === StockMovementType::Adjustment ? $quantity === 0 : $quantity <= 0) {
            throw new InvalidArgumentException('La cantidad del movimiento no es válida.');
        }

        $delta = $type->delta($quantity);

        return $batch->getConnection()->transaction(function () use ($batch, $type, $delta, $reason, $user): StockMovement {
            /** @var Batch $locked */
            $locked = Batch::query()->lockForUpdate()->findOrFail($batch->id);

            $balance = $locked->quantity + $delta;

            if ($balance < 0) {
                throw InsufficientStockException::forBatch($locked, abs($delta));
            }

            $locked->forceFill(['quantity' => $balance])->save();
            $batch->setRawAttributes($locked->getAttributes(), true);

            return StockMovement::create([
                'product_id' => $locked->product_id,
                'batch_id' => $locked->id,
                'user_id' => $user?->id,
                'type' => $type,
                'quantity' => $delta,
                'balance_after' => $balance,
                'reason' => $reason,
            ]);
        });
    }
}

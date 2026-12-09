<?php

declare(strict_types=1);

namespace App\Exceptions\Tenant\Pharmacy;

use App\Models\Tenant\Pharmacy\Batch;
use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public static function forBatch(Batch $batch, int $requested): self
    {
        return new self("Stock insuficiente en el lote {$batch->batch_number}: disponible {$batch->quantity}, solicitado {$requested}.");
    }
}

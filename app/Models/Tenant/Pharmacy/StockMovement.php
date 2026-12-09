<?php

declare(strict_types=1);

namespace App\Models\Tenant\Pharmacy;

use App\Enums\Tenant\Pharmacy\StockMovementType;
use App\Models\Tenant\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\TenantConnection;

/**
 * Append-only inventory ledger (kardex). Created by RegisterStockMovement only.
 *
 * @property int $id
 * @property int $product_id
 * @property int $batch_id
 * @property int|null $user_id
 * @property StockMovementType $type
 * @property int $quantity
 * @property int $balance_after
 * @property string|null $reason
 * @property-read Product $product
 * @property-read Batch $batch
 * @property-read User|null $user
 */
class StockMovement extends Model
{
    use TenantConnection;

    protected $table = 'pharmacy_stock_movements';

    /** @var list<string> */
    protected $fillable = [
        'product_id',
        'batch_id',
        'user_id',
        'type',
        'quantity',
        'balance_after',
        'reason',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'quantity' => 'integer',
            'balance_after' => 'integer',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<Batch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

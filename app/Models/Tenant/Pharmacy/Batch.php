<?php

declare(strict_types=1);

namespace App\Models\Tenant\Pharmacy;

use Carbon\CarbonImmutable;
use Database\Factories\Tenant\Pharmacy\BatchFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Database\Concerns\TenantConnection;

/**
 * A lot of a product with its own expiry date. `quantity` is the current stock of the lot
 * and must only be changed through App\Actions\Tenant\Pharmacy\RegisterStockMovement.
 *
 * @property int $id
 * @property int $product_id
 * @property string $batch_number
 * @property CarbonImmutable $expires_at
 * @property int $quantity
 * @property string $unit_cost
 * @property-read Product $product
 */
class Batch extends Model
{
    /** @use HasFactory<BatchFactory> */
    use HasFactory;

    use TenantConnection;

    protected $table = 'pharmacy_batches';

    /** @var list<string> */
    protected $fillable = [
        'batch_number',
        'expires_at',
        'unit_cost',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'quantity' => 0,
        'unit_cost' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'expires_at' => 'immutable_date',
            'quantity' => 'integer',
            'unit_cost' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isBefore(CarbonImmutable::today());
    }

    /**
     * Lots with stock that expire within the given number of days (including already expired ones).
     *
     * @param  Builder<Batch>  $query
     * @return Builder<Batch>
     */
    public function scopeExpiringWithin(Builder $query, int $days): Builder
    {
        return $query
            ->where('quantity', '>', 0)
            ->whereDate('expires_at', '<=', CarbonImmutable::today()->addDays($days));
    }
}

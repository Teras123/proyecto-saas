<?php

declare(strict_types=1);

namespace App\Models\Tenant\Pharmacy;

use Database\Factories\Tenant\Pharmacy\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Database\Concerns\TenantConnection;

/**
 * @property int $id
 * @property string $sku
 * @property string $name
 * @property string|null $active_ingredient
 * @property string|null $dosage_form
 * @property string|null $concentration
 * @property string $unit
 * @property bool $requires_prescription
 * @property int $min_stock
 * @property string $sale_price
 * @property bool $is_active
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use TenantConnection;

    protected $table = 'pharmacy_products';

    /** @var list<string> */
    protected $fillable = [
        'sku',
        'name',
        'active_ingredient',
        'dosage_form',
        'concentration',
        'unit',
        'requires_prescription',
        'min_stock',
        'sale_price',
        'is_active',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'unit' => 'unidad',
        'requires_prescription' => false,
        'min_stock' => 0,
        'sale_price' => 0,
        'is_active' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'requires_prescription' => 'boolean',
            'min_stock' => 'integer',
            'sale_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<Batch, $this> */
    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function stock(): int
    {
        return (int) $this->batches()->sum('quantity');
    }

    public function isLowStock(): bool
    {
        return $this->stock() <= $this->min_stock;
    }

    /**
     * Products whose total stock is at or below their minimum.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereRaw(
            '(select coalesce(sum(pharmacy_batches.quantity), 0) from pharmacy_batches where pharmacy_batches.product_id = pharmacy_products.id) <= pharmacy_products.min_stock'
        );
    }
}

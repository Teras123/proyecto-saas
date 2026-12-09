<?php

declare(strict_types=1);

namespace Database\Factories\Tenant\Pharmacy;

use App\Models\Tenant\Pharmacy\Batch;
use App\Models\Tenant\Pharmacy\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Creates lots with no stock. To add stock, use ReceiveBatch / RegisterStockMovement so the ledger stays consistent.
 *
 * @extends Factory<Batch>
 */
class BatchFactory extends Factory
{
    protected $model = Batch::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'batch_number' => strtoupper(fake()->unique()->bothify('L-#####')),
            'expires_at' => now()->addMonths(fake()->numberBetween(3, 24))->toDateString(),
            'quantity' => 0,
            'unit_cost' => fake()->randomFloat(2, 0.5, 100),
        ];
    }
}

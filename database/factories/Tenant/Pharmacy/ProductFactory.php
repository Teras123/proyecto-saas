<?php

declare(strict_types=1);

namespace Database\Factories\Tenant\Pharmacy;

use App\Models\Tenant\Pharmacy\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'sku' => strtoupper(fake()->unique()->bothify('MED-####-??')),
            'name' => ucfirst(fake()->unique()->word()) . ' ' . fake()->numerify('### mg'),
            'active_ingredient' => fake()->word(),
            'dosage_form' => fake()->randomElement(['Tableta', 'Cápsula', 'Jarabe', 'Inyectable']),
            'concentration' => fake()->randomElement(['500 mg', '250 mg/5 ml', '10 mg']),
            'unit' => 'unidad',
            'requires_prescription' => false,
            'min_stock' => 10,
            'sale_price' => fake()->randomFloat(2, 1, 200),
            'is_active' => true,
        ];
    }

    public function requiresPrescription(): static
    {
        return $this->state(fn (): array => ['requires_prescription' => true]);
    }
}

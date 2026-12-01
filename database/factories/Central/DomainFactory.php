<?php

declare(strict_types=1);

namespace Database\Factories\Central;

use App\Models\Central\Domain;
use App\Models\Central\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Domain>
 */
class DomainFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * The domain is a subdomain, served at <subdomain>.<central domain>.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'domain' => $this->faker->unique()->domainWord(),
            'tenant_id' => Tenant::factory(),
            'is_primary' => false,
            'is_fallback' => false,
        ];
    }

    /**
     * Make the domain the tenant's primary domain.
     */
    public function primary(): static
    {
        return $this->state(['is_primary' => true]);
    }

    /**
     * Make the domain the tenant's fallback domain.
     */
    public function fallback(): static
    {
        return $this->state(['is_fallback' => true]);
    }
}

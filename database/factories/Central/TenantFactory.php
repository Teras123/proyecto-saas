<?php

declare(strict_types=1);

namespace Database\Factories\Central;

use App\Models\Central\Domain;
use App\Models\Central\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    /**
     * The password of the tenant admin user, shared by all tenants created by this factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * The name, email, and password are used by the CreateTenantAdmin job to create the tenant's admin user.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $attributes = [
            'company' => $this->faker->company(),
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            // Marked ready after creation, see configure()
            'ready' => false,
            'trial_ends_at' => now()->addDays(config('saas.trial_days')),
        ];

        if (env('DB_DATABASE') === ':memory:') { // @phpstan-ignore larastan.noEnvCallsOutsideOfConfig
            $attributes['tenancy_db_name'] = ':memory:';
        }

        return $attributes;
    }

    /**
     * Configure the model factory.
     *
     * Mirrors CreateTenantAction. The tenant must not be ready while the TenantCreated
     * pipeline runs, otherwise the Tenant model's `updated` hook tries to sync the admin's
     * email before the tenant database exists. Once the pipeline has created the admin
     * user, the tenant no longer needs the admin's credentials.
     *
     * The Stripe customer is created before the name is cleared, since Cashier uses it
     * as the customer name. The flag set by withStripeCustomer() is stored in the
     * tenant's data column, so it's unset before saving.
     *
     * Tenants are identified by their domain, so a tenant without one is unusable. If no
     * domain was created using withDomain() or has(), which create domains before the
     * afterCreating callbacks run, a random subdomain is used, unless withoutDomain()
     * was used. Like the Stripe customer flag, the withoutDomain() flag is unset before saving.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Tenant $tenant) {
            if (! $tenant->getAttribute('_factory_without_domain') && $tenant->domains()->doesntExist()) {
                Domain::factory()->primary()->fallback()->for($tenant)->create();
            }

            unset($tenant->_factory_without_domain);

            // Loaded by the TenantCreated pipeline before the tenant had a domain
            $tenant->unsetRelation('primary_domain');
        })->afterCreating(function (Tenant $tenant) {
            if ($tenant->getAttribute('_factory_create_stripe_customer')) {
                $tenant->createAsStripeCustomer();
            }

            unset($tenant->_factory_create_stripe_customer);

            $tenant->update([
                'ready' => true,
                'name' => '',
                'password' => '',
            ]);
        });
    }

    /**
     * Use the given domain as the tenant's primary and fallback domain, instead of a random subdomain.
     *
     * Pass a subdomain (e.g. `foo` for foo.<central domain>) or a full domain (e.g. `foo.test`).
     */
    public function withDomain(string $domain): static
    {
        return $this->has(Domain::factory()->primary()->fallback()->state(['domain' => $domain]));
    }

    /**
     * Create the tenant without any domain, instead of a random subdomain.
     */
    public function withoutDomain(): static
    {
        return $this->state(['_factory_without_domain' => true]);
    }

    /**
     * Create the tenant as a Stripe customer, like CreateTenantAction does.
     */
    public function withStripeCustomer(): static
    {
        return $this->state(['_factory_create_stripe_customer' => true]);
    }
}

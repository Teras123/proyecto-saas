<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Central\Tenant;

/**
 * Create a tenant with the necessary information for the application.
 *
 * We don't use a listener here, because we want to be able to create "simplified" tenants in tests.
 * This action is only used when we need to create the tenant properly (with billing logic etc).
 */
class CreateTenantAction
{
    public function __invoke(
        array $data,
        string $domain,
        bool $createStripeCustomer = true
    ): Tenant
    {
        /** @var Tenant $tenant */
        $tenant = Tenant::pullPending(array_merge($data, [
            'ready' => false,
            'trial_ends_at' => now()->addDays(config('saas.trial_days')),
        ]));

        if (! $tenant->wasRecentlyCreated) {
            // Populate the pending tenant's dummy admin user with actual data
            // Note that without the wasRecentlyCreated check, the behavior
            // would effectively be the same. The check just provides clarity
            // and avoids attempting to update the already finalized admin user.
            $tenant->run(function ($tenant) use ($data) {
                if ($admin = $tenant->getAdmin()) {
                    $admin->update(array_merge($tenant->only(['name', 'email', 'password']), $data));
                }
            });
        }

        $tenant->createDomain([
            'domain' => $domain,
        ])->makePrimary()->makeFallback();

        if ($createStripeCustomer && config('cashier.key')) {
            $tenant->createAsStripeCustomer();
        }

        // Mark tenant as ready.
        // Also unset unnecessary credentials -- these were
        // already used for creating a tenant admin,
        // and the tenant itself doesn't need them.
        $tenant->update([
            'ready' => true,
            'name' => '',
            'password' => '',
        ]);

        return $tenant;
    }
}

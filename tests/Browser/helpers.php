<?php

declare(strict_types=1);

use App\Models\Tenant\User;
use Pest\Browser\Api\PendingAwaitablePage;

/**
 * Visit the app of the current tenant, logged in (defaults to the tenant's admin user).
 */
function tenantVisit(string $path, ?User $user = null): PendingAwaitablePage
{
    $tenant = tenant();

    // Use the tenant's primary domain as the host so that visit() visits the tenant app
    $tenantHost = parse_url($tenant->route('tenant.home'), PHP_URL_HOST);

    pest()->browser()->withHost($tenantHost);

    auth('web')->login($user ?? $tenant->getAdmin());

    return visit($path);
}

/**
 * Create a tenant user that isn't the owner.
 */
function createTenantUser(): User
{
    return User::factory()->create();
}

/**
 * Visit the central app.
 *
 * Before visiting, set the browser's host to the central domain to make visit() visit the central app.
 */
function centralVisit(string $path): PendingAwaitablePage
{
    $centralDomain = config('tenancy.identification.central_domains')[0];

    pest()->browser()->withHost($centralDomain);

    return visit($path);
}

<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use App\Models\Central\Tenant;
use Laravel\Fortify\Features;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\ParallelTesting;
use Laravel\Cashier\Cashier;

abstract class TestCase extends BaseTestCase
{
    use CreatesTenants, RefreshDatabase;

    /** IDs of the Stripe customers created inside tests */
    protected array $stripeCustomers = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Clear the cache since when using the file CACHE_STORE, it persists between tests
        Cache::flush();

        // Configure a specific prefix for tenant databases so that they can be deleted easily
        // if some remain despite all the cleanup logic here.
        // We also use the parallel testing token here in case a tenant is being created with a specific ID.
        $parallelToken = ParallelTesting::token();
        config(['tenancy.database.prefix' => 'testing_tenant_' . ($parallelToken ? ($parallelToken . '_') : '')]);

        static::setUpTenantCreationListener();

        // Track all Stripe customers created inside tests so that they can be deleted in tearDown()
        Tenant::updated(function (Tenant $tenant) {
            if ($tenant->wasChanged('stripe_id') && $tenant->hasStripeId()) {
                $this->stripeCustomers[] = $tenant->stripe_id;
            }
        });
    }

    protected function tearDown(): void
    {
        if (Event::isFake()) {
            // Revert Event::fake() so tenancy()->end() works
            Event::swap($real = Event::getFacadeRoot()->dispatcher);
            Model::setEventDispatcher($real);
            Cache::refreshEventDispatcher();
        }

        // Return to central context for the teardown
        tenancy()->end();

        static::cleanUpTenants();

        foreach ($this->stripeCustomers as $stripeId) {
            try {
                Cashier::stripe()->customers->delete($stripeId);
            } catch (\Throwable) {}
        }

        parent::tearDown();
    }

    public static function cleanUpTenants(): void
    {
        // If *any other* place deleted the testing tenant (e.g. by deleting all tenants)
        // detect that here so that a new testing tenant is created.
        $db = static::$testingTenant?->database();
        if (static::$testingTenant && ! $db->manager()->databaseExists($db->getName())) {
            static::$testingTenant = null;
            static::$testingTenantDomains = null;
        }

        if (static::$tenantsCreated) {
            // Even though the central database's records revert by running in a transaction,
            // tenant DBs (and storage directories with symlinks) remain.
            // Therefore, we have to clean them up here. We do that by calling delete() on each Tenant model.
            foreach (Tenant::withPending()->cursor() as $tenant) {
                try {
                    if (! $tenant->is(static::$testingTenant)) {
                        $tenant->delete();
                    }
                } catch (\Throwable) {}
            }
        }

        // Note: The cleanup above *may not be sufficient* in all cases. For instance, if the test that has created
        // a particular tenant fails, the cleanup might not run correctly, leaving behind a database/testing_tenant*
        // file or a tenant storage directory. That will generally not be a problem, however if you have a test where
        // you create a tenant *with a specific ID*, some future test runs may fail due to an existing database file.
        //
        // To address those cases, you can run `rm database/testing_tenant*` manually. Or the equivalent for your
        // database driver of choice.

        static::$tenantsCreated = false;
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}

<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Central\Tenant;
use App\Actions\CreateTenantAction;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\ParallelTesting;
use App\Models\Central\Domain;
use Illuminate\Database\Eloquent\Collection;

trait CreatesTenants
{
    /** Only used with SQLite files */
    protected static ?string $testingTenantDatabase = null;

    protected static bool $testingTenantDeletionScheduled = false;

    /**
     * This becomes true when a tenant that's NOT a TenantTestCase
     * "test tenant" is created. On tearDown(), this will trigger
     * tenant database deletion.
     */
    public static bool $tenantsCreated = false;

    public static ?Tenant $testingTenant = null;

    public static ?Collection $testingTenantDomains = null;

    public function createTenant(
        array $data = [],
        ?string $domain = null,
        bool $createStripeCustomer = false
    ): Tenant
    {
        // TestCase::setUp() configures the tenant database prefix, but only after the testing tenant is created,
        // so only tenant databases created after that point (i.e. inside tests) are affected by that config change.
        // Set the prefix here so that the *testing* tenant uses the same database prefix.
        $parallelToken = ParallelTesting::token();
        config(['tenancy.database.prefix' => 'testing_tenant_' . ($parallelToken ? ($parallelToken . '_') : '')]);

        $domain ??= str()->random(10);

        if (! env('STRIPE_KEY')) {
            $createStripeCustomer = false;
        }

        $defaults = [
            'company' => 'Acme Corporation',
            'name' => 'John Doe',
            'email' => strtolower(str()->random(8)) . '@tenant.localhost',
            'password' => Hash::make('password'),
        ];

        // If a pending tenant exists, CreateTenantAction pulls it instead of creating a new one.
        // Pending tenants already have a named in-memory database (set by setUpTenantCreationListener()),
        // so passing db_name here would overwrite it.
        if (env('DB_DATABASE') === ':memory:' && ! Tenant::onlyPending()->exists()) {
            $defaults['tenancy_db_name'] = ':memory:';
        }

        $tenant = (new CreateTenantAction)(
            array_merge($defaults, $data),
            $domain,
            $createStripeCustomer
        );

        return $tenant;
    }

    /** Intended for tenants created in tests, NOT the testing tenant */
    public static function setUpTenantCreationListener(): void
    {
        Tenant::created(static fn () => static::$tenantsCreated = true);

        if (env('DB_DATABASE') === ':memory:') {
            Tenant::creating(static function (Tenant $tenant): void {
                if (! $tenant->getInternal('db_name')) {
                    // Tenancy substitutes this with a *named* in-memory database
                    $tenant->setInternal('db_name', ':memory:');
                }
            });
        }
    }

    public function getTestingTenant(): Tenant
    {
        $tenant = Tenant::withoutPending()->firstOr(function () {
            $tenantsCreated = static::$tenantsCreated;

            $tenant = $this->createTenant();

            static::$tenantsCreated = $tenantsCreated ?: false;

            return $tenant;
        });

        $dbDriver = config('database.connections.' . env('DB_CONNECTION') . '.driver');

        if ($dbDriver === 'sqlite' && ! str($tenant->getInternal('db_name'))->contains('_tenancy_inmemory_')) {
            // Needs to be a primitive value since all of Laravel is cleaned up by then
            static::$testingTenantDatabase = database_path($tenant->getInternal('db_name'));

            if (! static::$testingTenantDeletionScheduled) {
                // Since the same tenant database is reused for ALL tests, we only delete it when
                // the entire process is shutting down. At that point, Laravel is not accessible
                // so we can only store primitive values like the database path and use simple
                // logic like unlink(). This COULD be done with MySQL too (you could just rewrite
                // this code to connect via PDO and delete the database) but there's no trivial
                // way to do that generically, like using $tenant->delete(), so it's recommended
                // to just keep the loop in TestCase::tearDown() for deleting each tenant when
                // using MySQL.
                register_shutdown_function(static fn () => @unlink(static::$testingTenantDatabase));

                static::$testingTenantDeletionScheduled = true;
            }
        }

        // We clone these so that they're independent instances that won't be affected by any changes made at runtime
        // and preserve a perfect copy of the tenant's original state
        static::$testingTenant = clone $tenant;
        static::$testingTenantDomains = $tenant->domains->map(fn (Domain $domain) => clone $domain);

        return $tenant;
    }

    public function initializeTenant(): void
    {
        tenancy()->initialize($this->getTestingTenant());
    }
}

<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Central\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\Central\Domain;

/** @mixin CreatesTenants */
trait RefreshDatabaseWithTenant
{
    use RefreshDatabase {
        beginDatabaseTransaction as parentBeginDatabaseTransaction;
    }

    public function beginDatabaseTransaction(): void
    {
        // Start a transaction for the central database
        $this->parentBeginDatabaseTransaction();

        if (static::$testingTenant !== null) {
            // Restore testing tenant's central records rolled back in a previous transaction.
            // The testing tenant's DB still exists, so skip the events (they'd create it again).
            Tenant::withoutEvents(fn () => Tenant::create(static::$testingTenant->getAttributes()));
            Domain::withoutEvents(function () {
                foreach (static::$testingTenantDomains as $domain) {
                    Domain::create($domain->getAttributes());
                }
            });
        }

        $this->initializeTenant();

        // Start a transaction for the tenant database
        $this->parentBeginDatabaseTransaction();

        $this->preserveTenantTransaction();
    }

    /**
     * Tenancy disconnects the tenant connection whenever tenancy ends or switches to another tenant
     * (e.g. when another tenant is created), which would discard the test's tenant transaction.
     *
     * To prevent that, we keep a reference to the PDO holding the transaction and, while the transaction
     * is open, reuse it whenever a connection to the testing tenant's database is created again.
     */
    protected function preserveTenantTransaction(): void
    {
        $database = DB::connection('tenant')->getConfig('database');
        $pdo = DB::connection('tenant')->getPdo();

        DB::extend('tenant', function (array $config, string $name) use ($database, $pdo) {
            $connection = $this->app['db.factory']->make($config, $name);

            if ($config['database'] === $database && $pdo->inTransaction()) {
                $connection->setPdo($pdo);

                // setPdo() resets the transaction level and disconnecting removed the transaction from
                // the transaction manager, so we restore both to match the PDO's open transaction
                (fn () => $this->transactions = 1)->call($connection);
                $this->app['db.transactions']->begin($name, 1);
            }

            return $connection;
        });

        // Since the PDO outlives the tenant connection, its transaction has to be rolled back explicitly
        $this->beforeApplicationDestroyed(fn () => $pdo->inTransaction() && $pdo->rollBack());
    }
}

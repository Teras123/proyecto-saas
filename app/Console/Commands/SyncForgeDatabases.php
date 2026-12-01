<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\ForgeManager;
use App\Models\Central\Tenant;
use Illuminate\Console\Command;

/**
 * Check if any unsynced databases are now acknowledged by Forge and if so, store their
 * Forge DB IDs on the corresponding tenants ($tenant->forge_database_id).
 * If any databases were synced, update your Forge's database backup configuration.
 *
 * Synced databases (those with forge_database_id set) are automatically included
 * in the backup configuration.
 *
 * @see ForgeManager
 */
class SyncForgeDatabases extends Command
{
    protected $signature = 'forge:sync-databases';

    protected $description = 'Store IDs of synced databases and if any DBs were synced, update the DB backup configuration to include the newly synced DBs';

    public function handle(): int
    {
        $manager = platformManager();

        if (! $manager instanceof ForgeManager) {
            return static::FAILURE;
        }

        $anyDatabasesSynced = $this->storeForgeDbIdOnTenants($manager);

        if ($anyDatabasesSynced) {
            $manager->updateBackupConfiguration();
        }

        return static::SUCCESS;
    }

    /** Get synced databases and store their Forge IDs on tenants. */
    protected function storeForgeDbIdOnTenants(ForgeManager $manager): bool
    {
        $unsyncedTenants = Tenant::withoutPending()
            ->whereNull('data->forge_database_id')
            ->get()
            ->filter(fn (Tenant $tenant) => (bool) $tenant->tenancy_db_name)
            ->keyBy('tenancy_db_name');

        if ($unsyncedTenants->isEmpty()) {
            return false;
        }

        $acknowledgedDatabases = collect($manager->databasesAcknowledged($unsyncedTenants->keys()->all()))->filter();

        foreach ($acknowledgedDatabases as $databaseName => $forgeDbId) {
            $unsyncedTenants[$databaseName]->update(['forge_database_id' => $forgeDbId]);
        }

        return $acknowledgedDatabases->isNotEmpty();
    }
}

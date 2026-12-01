<?php

declare(strict_types=1);

namespace App;

use App\Models\Central\Domain;
use App\Models\Central\Tenant;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Response;
use Illuminate\Config\Repository;
use App\Exceptions\PlatformException;

class ForgeManager implements PlatformManager
{
    protected string $token;

    protected string $site;

    protected string $server;

    protected string $organization;

    protected string $backupConfiguration;

    protected int $centralDatabaseId;

    public function __construct(Repository $config)
    {
        $this->site = $config->get('services.forge.site');
        $this->token = $config->get('services.forge.token');
        $this->server = $config->get('services.forge.server');
        $this->organization = $config->get('services.forge.organization');
        $this->backupConfiguration = $config->get('services.forge.backup_configuration');

        // Optional, see updateBackupConfiguration(). An unset env var casts to 0, which we treat as not configured.
        $this->centralDatabaseId = (int) $config->get('services.forge.central_database_id');
    }

    public function configured(): bool
    {
        return $this->token && $this->site && $this->server && $this->organization;
    }

    /**
     * Fetch a page of the schemas acknowledged by Forge.
     *
     * The "list database schemas" endpoint is paginated (30 records per page by default).
     * Pass a cursor to fetch a specific page. With no cursor, the first page will be returned.
     * The results are sorted by newest.
     *
     * Used as a helper for databasesAcknowledged().
     *
     * https://forge.laravel.com/docs/api-reference/databases/list-database-schemas
     */
    protected function getDatabasesPage(?string $cursor = null): Response
    {
        // Sorting by the creation date alone skips databases acknowledged in the same second.
        // Adding a secondary sorting key (name) solves that problem.
        $query = ['sort' => '-created_at,-name'];

        if ($cursor !== null) {
            $query['page'] = ['cursor' => $cursor];
        }

        /** @var Response $response */
        $response = Http::withToken($this->token)->asJson()->acceptJson()
            ->get("https://forge.laravel.com/api/orgs/{$this->organization}/servers/{$this->server}/database/schemas", $query);

        if ($response->failed()) {
            throw new PlatformException('Failed to retrieve databases from Forge.', $response);
        }

        return $response;
    }

    public function acknowledgeDatabase(Tenant $tenant): bool
    {
        if (! $this->configured()) {
            return false;
        }

        // Check if database already exists in Forge
        if ($tenant->forge_database_id) {
            /**
             * Database already synced (= acknowledged by Forge)
             *
             * @see App\Console\Commands\SyncForgeDatabases
             */
            return true;
        }

        // Trigger a database sync on Forge so it picks up the new database
        $response = Http::withToken($this->token)->asJson()->acceptJson()
            ->post("https://forge.laravel.com/api/orgs/{$this->organization}/servers/{$this->server}/database/schemas/synchronizations");

        if ($response->failed()) {
            throw new PlatformException('Failed to sync databases with Forge.', $response);
        }

        return true;
    }

    public function forgetDatabase(Tenant $tenant): bool
    {
        if (! $this->configured()) {
            return false;
        }

        $forgeDatabaseId = $tenant->forge_database_id;

        if (! $forgeDatabaseId) {
            return false;
        }

        // Forge won't delete a database that a backup configuration still references.
        // Before sending the delete request, we have to rebuild the backup configuration without this database.
        // By the time this runs, the tenant is already deleted, so updateBackupConfiguration() rebuilds the database
        // list from the central database + the remaining tenants (excluding the one being deleted).
        $this->updateBackupConfiguration();

        /** @var Response $response */
        $response = Http::withToken($this->token)->asJson()->acceptJson()
            ->delete("https://forge.laravel.com/api/orgs/{$this->organization}/servers/{$this->server}/database/schemas/{$forgeDatabaseId}");

        if ($response->notFound()) {
            $tenant->update(['forge_database_id' => null]);

            return false;
        }

        if ($response->failed()) {
            throw new PlatformException('Failed to remove database from Forge.', $response);
        }

        $tenant->update(['forge_database_id' => null]);

        return true;
    }

    /**
     * Return an array with the passed database names as keys,
     * and their Forge database ID as values (or null if not acknowledged).
     *
     * E.g.:
     * [
     *     'tenantfoo' => 12345, // acknowledged (Forge database ID is 12345)
     *     'tenantbar' => null, // not acknowledged
     * ]
     */
    public function databasesAcknowledged(array $databases): array
    {
        $acknowledged = collect($databases)->mapWithKeys(fn ($dbName) => [$dbName => null]);

        // The database list is paginated, so we page through it
        // with the cursor until all the passed databases are
        // found by name or we run out of pages.
        $cursor = null;

        do {
            $response = $this->getDatabasesPage($cursor);

            foreach ($response->json('data') as $schema) {
                $name = data_get($schema, 'attributes.name');

                if ($acknowledged->has($name)) {
                    $acknowledged[$name] = data_get($schema, 'id');
                }
            }

            if (! $acknowledged->contains(fn ($forgeDatabaseId) => $forgeDatabaseId === null)) {
                // All passed databases found
                break;
            }

            $cursor = $response->json('meta.next_cursor');
        } while ($cursor !== null);

        return $acknowledged->all();
    }

    /**
     * Add database to backup configuration (if backup configuration ID is set).
     */
    public function updateBackupConfiguration(): bool
    {
        if (! $this->configured() || ! $this->backupConfiguration) {
            return false;
        }

        /** @var Response $backupConfigurationResponse */
        $backupConfigurationResponse = Http::withToken($this->token)->asJson()->acceptJson()
            ->get("https://forge.laravel.com/api/orgs/{$this->organization}/servers/{$this->server}/database/backups/{$this->backupConfiguration}");

        if ($backupConfigurationResponse->failed()) {
            throw new PlatformException("Failed to retrieve backup configuration '{$this->backupConfiguration}' from Forge.", $backupConfigurationResponse);
        }

        $backupConfig = $backupConfigurationResponse->json('data.attributes');

        // Include the central database here, not just the tenant databases. Forge won't let a
        // backup configuration be empty, and it won't delete a database while a configuration still
        // includes it. So if we only tracked tenant databases, deleting the last tenant would get
        // stuck -- its database would be the only one left and Forge would refuse to remove it. Keeping
        // the central database in the list avoids that, and it's a database you'll likely want backed up anyway.

        // The central database's Forge ID doesn't change. When FORGE_CENTRAL_DATABASE_ID is set we use it
        // directly, otherwise we look it up once and cache it for a day (in the global cache, since the
        // ID is central data, not tenant-specific).
        $centralDatabaseId = $this->centralDatabaseId;

        if (! $centralDatabaseId) {
            $centralConnection = config('tenancy.database.central_connection');
            $centralDatabaseName = config("database.connections.{$centralConnection}.database");

            // The central database is always known to Forge (it's created when the server is provisioned),
            // so a missing ID means something is misconfigured. We throw rather than quietly build a backup
            // configuration without it. Throwing from inside the closure keeps the bad result out of the cache.
            $centralDatabaseId = (int) global_cache()->remember(
                "forge_central_database_id_{$this->server}_{$centralDatabaseName}",
                now()->addDay(),
                fn () => $this->databasesAcknowledged([$centralDatabaseName])[$centralDatabaseName]
                    ?? throw new PlatformException("Central database '{$centralDatabaseName}' not found on Forge."),
            );
        }

        // Get all synced tenant database IDs (determined by presence of forge_database_id on tenant)
        $tenantDatabaseIds = Tenant::withoutPending()
            ->whereNotNull('data->forge_database_id')
            ->get()
            ->pluck('forge_database_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $databaseIds = array_values(array_unique(array_filter([$centralDatabaseId, ...$tenantDatabaseIds])));

        /**
         * Update the database backup configuration so that it has the current, updated DB list.
         * The rest of the settings stay the same.
         *
         * @var Response $updateBackupConfigResponse
         */
        $updateBackupConfigResponse = Http::withToken($this->token)->asJson()->acceptJson()
            ->put("https://forge.laravel.com/api/orgs/{$this->organization}/servers/{$this->server}/database/backups/{$this->backupConfiguration}", [
                'storage_provider_id' => $backupConfig['storage_provider_id'],
                'frequency' => $backupConfig['schedule'],
                'retention' => $backupConfig['retention'],
                'database_ids' => $databaseIds,
                'day' => $backupConfig['day_of_week'],
                'time' => $backupConfig['time'],
                'cron' => $backupConfig['cron_schedule'],
            ]);

        if ($updateBackupConfigResponse->failed()) {
            throw new PlatformException('Failed to update backup configuration.', $updateBackupConfigResponse);
        }

        return true;
    }

    /**
     * Fetch a page of the site's domains from Forge.
     *
     * The "list domains" endpoint is paginated (30 records per page by default).
     * Pass a cursor to fetch a specific page. With no cursor, the first page will be returned.
     *
     * Used as a helper for getDomainId().
     */
    protected function getDomainsPage(?string $cursor = null): Response
    {
        $query = $cursor === null ? [] : ['page' => ['cursor' => $cursor]];

        /** @var Response $response */
        $response = Http::withToken($this->token)->asJson()->acceptJson()
            ->get("https://forge.laravel.com/api/orgs/{$this->organization}/servers/{$this->server}/sites/{$this->site}/domains", $query);

        if ($response->failed()) {
            throw new PlatformException('Failed to retrieve domains from Forge.', $response);
        }

        return $response;
    }

    /**
     * Get the domain's Forge domain record ID.
     *
     * Prefers the ID stored by addDomain(). Domains without a stored ID
     * (e.g. added before the forge_id column existed) are looked up by name.
     *
     * Because the domains list is paginated, the lookup pages through it with
     * the cursor until the domain turns up, then stores the found ID so the
     * lookup (and its extra requests) only happens once.
     */
    protected function getDomainId(Domain $domain): ?string
    {
        if ($domain->forge_id) {
            return $domain->forge_id;
        }

        // No stored ID, so we have to look the domain up by name,
        // paging through the list with the cursor until we find it
        // or run out of pages.
        $cursor = null;

        do {
            $response = $this->getDomainsPage($cursor);

            $forgeDomain = collect($response->json('data'))->first(function ($domainRecord) use ($domain) {
                return data_get($domainRecord, 'attributes.name') === $domain->domain;
            });

            if ($forgeDomain) {
                // Store the found ID so later getDomainId() calls skip the lookup.
                //
                // When the domain has already been deleted locally (e.g. in removeDomain(),
                // which runs on the DomainDeleted event), the model no longer exists,
                // so update() returns false without even touching the DB, making this a no-op.
                $domain->update(['forge_id' => $forgeDomain['id']]);

                return $forgeDomain['id'];
            }

            $cursor = $response->json('meta.next_cursor');
        } while ($cursor !== null);

        return null;
    }

    public function addDomain(Domain $domain): bool
    {
        if (! $this->configured() || $domain->isSubdomain()) {
            return false;
        }

        /** @var Response $addDomainResponse */
        $addDomainResponse = Http::withToken($this->token)->asJson()->acceptJson()
            ->post("https://forge.laravel.com/api/orgs/{$this->organization}/servers/{$this->server}/sites/{$this->site}/domains", [
                'name' => $domain->domain,
                'allow_wildcard_subdomains' => false,
                'www_redirect_type' => 'none',
            ]);

        if ($addDomainResponse->failed()) {
            throw new PlatformException("Failed to add domain '{$domain->domain}' to Forge.", $addDomainResponse);
        }

        // Store the Forge domain record ID so the other domain methods
        // don't have to fetch Forge's paginated domain list to look it up.
        //
        // updateQuietly() here, unlike other places which use a
        // plain update() for $domain->forge_id.
        // addDomain() runs inside the domain's DomainCreated
        // event, before Eloquent syncs the model's "original" attributes, so a
        // normal update() would make the Domain::updating guard throw
        // DomainCannotBeChangedException (this is the one place that needs it).
        $domain->updateQuietly(['forge_id' => $addDomainResponse->json('data.id')]);

        return true;
    }

    public function removeDomain(Domain $domain): bool
    {
        if (! $this->configured() || $domain->isSubdomain()) {
            return false;
        }

        $domainId = $this->getDomainId($domain);

        if (! $domainId) {
            return false;
        }

        /** @var Response $removeDomainResponse */
        $removeDomainResponse = Http::withToken($this->token)->asJson()->acceptJson()
            ->delete("https://forge.laravel.com/api/orgs/{$this->organization}/servers/{$this->server}/sites/{$this->site}/domains/{$domainId}");

        if ($removeDomainResponse->notFound()) {
            // Domain already gone from Forge (e.g. removed manually)
            return false;
        }

        if ($removeDomainResponse->failed()) {
            throw new PlatformException("Failed to remove domain '{$domain->domain}' from Forge.", $removeDomainResponse);
        }

        return true;
    }

    public function requestCertificate(Domain $domain): bool
    {
        if (! $this->configured() || $domain->isSubdomain()) {
            return false;
        }

        $domainId = $this->getDomainId($domain);

        if (! $domainId) {
            return false;
        }

        /** @var Response $requestCertificateResponse */
        $requestCertificateResponse = Http::withToken($this->token)->asJson()->acceptJson()
            ->post(
                "https://forge.laravel.com/api/orgs/{$this->organization}/servers/{$this->server}/sites/{$this->site}/domains/{$domainId}/certificates",
                [
                    'type' => 'letsencrypt',
                    'letsencrypt' => [
                        'verification_method' => 'http-01',
                        'key_type' => 'ecdsa',
                    ],
                ]
            );

        if ($requestCertificateResponse->notFound()) {
            // The stored Forge ID is stale (the domain no longer exists on Forge).
            // Clear it so the next attempt looks the domain up by name again.
            $domain->update(['forge_id' => null]);

            return false;
        }

        if ($requestCertificateResponse->failed()) {
            throw new PlatformException('Requesting certificate failed.', $requestCertificateResponse);
        }

        // Note: If your domains have multiple certificates,
        // it could make sense to e.g. set 'forge_certificate_id'
        // here and work with that in getCertificateStatus and revokeCertificate.
        $domain->update(['certificate_status' => 'pending']);

        return true;
    }

    /**
     * Fetch status of a domain's first SSL certificate.
     *
     * We list the domain's certificates instead of fetching the active
     * one because pending certificates aren't active yet.
     *
     * Forge allows multiple certificates per domain (only one can be
     * active at a time), but here, it's assumed that a domain only has
     * one certificate.
     *
     * If your domains use multiple certificates, you should
     * e.g. store the ID of the one managed by this app in the domain
     * and work with that instead of assuming the first fetched certificate
     * is the one managed by your app.
     *
     * @see App\Console\Commands\CheckCertificates
     */
    public function getCertificateStatus(Domain $domain): ?string
    {
        if (! $this->configured() || $domain->isSubdomain()) {
            return null;
        }

        $domainId = $this->getDomainId($domain);

        if (! $domainId) {
            // Forge domain not found
            return null;
        }

        /** @var Response $getAllCertificatesResponse */
        $getAllCertificatesResponse = Http::withToken($this->token)->asJson()->acceptJson()
            ->get("https://forge.laravel.com/api/orgs/{$this->organization}/servers/{$this->server}/sites/{$this->site}/domains/{$domainId}/certificates");

        if ($getAllCertificatesResponse->notFound()) {
            // The stored Forge ID is stale (the domain no longer exists on Forge).
            // Clear it so the next check looks the domain up by name again.
            $domain->update(['forge_id' => null]);

            return 'pending';
        }

        if ($getAllCertificatesResponse->failed()) {
            // Failed because of e.g. a network issue/Forge API is down.
            // Pending status ensures the proper status will be fetched later using the CheckCertificates command.
            return 'pending';
        }

        $certificates = collect($getAllCertificatesResponse->json('data'));

        // Get the status of the domain's first certificate (if any).
        // If the domain has no certificates, consider the certificate revoked.
        return data_get($certificates->first(), 'attributes.status', 'revoked');
    }

    public function revokeCertificate(Domain $domain): bool
    {
        if (! $this->configured() || $domain->isSubdomain()) {
            return false;
        }

        $domainId = $this->getDomainId($domain);

        if (! $domainId) {
            // Forge domain not found
            return false;
        }

        /** @var Response $activeCertificateResponse */
        $activeCertificateResponse = Http::withToken($this->token)->asJson()->acceptJson()
            ->get("https://forge.laravel.com/api/orgs/{$this->organization}/servers/{$this->server}/sites/{$this->site}/domains/{$domainId}/certificates/active");

        if ($activeCertificateResponse->notFound()) {
            // No active certificate found, consider it revoked
            $domain->update(['certificate_status' => 'revoked']);

            return false;
        }

        if ($activeCertificateResponse->failed()) {
            // Failed because of e.g. a network issue/Forge API is down.
            throw new PlatformException('Failed to retrieve certificate from Forge.', $activeCertificateResponse);
        }

        $certificateId = $activeCertificateResponse->json('data.id');

        /** @var Response $revokeCertificateResponse */
        $revokeCertificateResponse = Http::withToken($this->token)->asJson()->acceptJson()
            ->delete("https://forge.laravel.com/api/orgs/{$this->organization}/servers/{$this->server}/sites/{$this->site}/domains/{$domainId}/certificates/{$certificateId}");

        if ($revokeCertificateResponse->failed()) {
            throw new PlatformException('Revoking certificate failed.', $revokeCertificateResponse);
        }

        $domain->update(['certificate_status' => 'pending']);

        return true;
    }
}

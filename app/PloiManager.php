<?php

declare(strict_types=1);

namespace App;

use App\Exceptions\PlatformException;
use App\Models\Central\Domain;
use App\Models\Central\Tenant;
use Illuminate\Config\Repository;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class PloiManager implements PlatformManager
{
    protected string $token;

    protected string $site;

    protected string $server;

    public function __construct(Repository $config)
    {
        $this->site = $config->get('services.ploi.site');
        $this->token = $config->get('services.ploi.token');
        $this->server = $config->get('services.ploi.server');
    }

    public function configured(): bool
    {
        return $this->token && $this->site && $this->server;
    }

    public function addDomain(Domain $domain): bool
    {
        if (! $this->configured() || $domain->isSubdomain()) {
            return false;
        }

        /** @var Response $addDomainResponse */
        $addDomainResponse = Http::withToken($this->token)->asJson()->acceptJson()
            ->post("https://ploi.io/api/servers/{$this->server}/sites/{$this->site}/tenants", [
                'tenants' => [$domain->domain],
            ]);

        if ($addDomainResponse->failed()) {
            throw new PlatformException("Failed to add domain '{$domain->domain}' to Ploi.", $addDomainResponse);
        }

        return true;
    }

    public function removeDomain(Domain $domain): bool
    {
        if (! $this->configured() || $domain->isSubdomain()) {
            // Subdomains cannot be managed
            return false;
        }

        /** @var Response $removeDomainResponse */
        $removeDomainResponse = Http::withToken($this->token)->asJson()->acceptJson()
            ->delete("https://ploi.io/api/servers/{$this->server}/sites/{$this->site}/tenants/$domain->domain");

        if ($removeDomainResponse->failed()) {
            throw new PlatformException("Failed to remove domain '{$domain->domain}' from Ploi.", $removeDomainResponse);
        }

        return true;
    }

    public function requestCertificate(Domain $domain): bool
    {
        if (! $this->configured() || $domain->isSubdomain()) {
            return false;
        }

        /** @var Response $requestCertificateResponse */
        $requestCertificateResponse = Http::withToken($this->token)->asJson()->acceptJson()
            ->post("https://ploi.io/api/servers/{$this->server}/sites/{$this->site}/tenants/{$domain->domain}/request-certificate", [
                'webhook' => $domain->tenant->route('tenant.ploi.certificate.issued'),
            ]);

        if ($requestCertificateResponse->failed()) {
            throw new PlatformException('Requesting certificate failed.', $requestCertificateResponse);
        }

        $domain->update(['certificate_status' => 'pending']);

        return true;
    }

    public function revokeCertificate(Domain $domain): bool
    {
        if (! $this->configured() || $domain->isSubdomain()) {
            return false;
        }

        /** @var Response $revokeCertificateResponse */
        $revokeCertificateResponse = Http::withToken($this->token)->asJson()->acceptJson()
            ->post("https://ploi.io/api/servers/{$this->server}/sites/{$this->site}/tenants/{$domain->domain}/revoke-certificate", [
                'webhook' => $domain->tenant->route('tenant.ploi.certificate.revoked'),
            ]);

        if ($revokeCertificateResponse->failed()) {
            throw new PlatformException('Revoking certificate failed.', $revokeCertificateResponse);
        }

        $domain->update(['certificate_status' => 'pending']);

        return true;
    }

    public function acknowledgeDatabase(Tenant $tenant): bool
    {
        if (! $this->configured()) {
            return false;
        }

        $databaseName = $tenant->database()->getName();

        /** @var Response $acknowledgeResponse */
        $acknowledgeResponse = Http::withToken($this->token)->asJson()->acceptJson()
            ->post("https://ploi.io/api/servers/{$this->server}/databases/acknowledge", [
                'name' => $databaseName,
                'description' => 'Tenant database',
            ]);

        if ($acknowledgeResponse->failed()) {
            throw new PlatformException("Failed to acknowledge database '{$databaseName}'.", $acknowledgeResponse);
        }

        $dbData = $acknowledgeResponse->json('data');

        $tenant->update(['ploi_database_id' => $dbData['id']]);

        if (! config('services.ploi.backup_parameters.backup_configuration')) {
            return true;
        }

        // If your backup config ID is set, create a backup configuration for the database.
        // https://developers.ploi.io/database/create-database-backup

        /** @var Response $backupConfigResponse */
        $backupConfigResponse = Http::withToken($this->token)->asJson()->acceptJson()
            ->post('https://ploi.io/api/backups/database', array_merge([
                'server' => $dbData['server_id'],
                'databases' => [$dbData['id']],
            ], config('services.ploi.backup_parameters')));

        if ($backupConfigResponse->failed()) {
            throw new PlatformException("Failed to create backup configuration for database '{$databaseName}' (your backup_parameters config is probably invalid).", $backupConfigResponse);
        }

        return true;
    }

    public function forgetDatabase(Tenant $tenant): bool
    {
        if (! $this->configured()) {
            return false;
        }

        $databaseId = $tenant->ploi_database_id;

        if (! $databaseId) {
            return false;
        }

        // Forget the database
        /** @var Response $forgetDatabaseResponse */
        $forgetDatabaseResponse = Http::withToken($this->token)->asJson()->acceptJson()
            ->delete("https://ploi.io/api/servers/{$this->server}/databases/{$databaseId}/forget");

        if ($forgetDatabaseResponse->failed()) {
            throw new PlatformException('Failed to forget the database.', $forgetDatabaseResponse);
        }

        return true;
    }
}

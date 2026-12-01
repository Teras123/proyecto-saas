<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\PlatformManager;
use App\Models\Central\Domain;
use App\Models\Central\Tenant;

/**
 * Basic platform manager used for testing
 * request/revoke certificate UI.
 */
class FakePlatformManager implements PlatformManager
{
    public function configured(): bool
    {
        return true;
    }

    public function addDomain(Domain $domain): bool
    {
        return true;
    }

    public function removeDomain(Domain $domain): bool
    {
        return true;
    }

    public function requestCertificate(Domain $domain): bool
    {
        $domain->update(['certificate_status' => 'pending']);

        return true;
    }

    public function revokeCertificate(Domain $domain): bool
    {
        $domain->update(['certificate_status' => 'revoked']);

        return true;
    }

    public function acknowledgeDatabase(Tenant $tenant): bool
    {
        return true;
    }

    public function forgetDatabase(Tenant $tenant): bool
    {
        return true;
    }
}

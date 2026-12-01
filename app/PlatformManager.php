<?php

declare(strict_types=1);

namespace App;

use App\Models\Central\Domain;
use App\Models\Central\Tenant;

/**
 * Platform managers provide API for interacting with the server platform (Ploi, Forge, etc).
 *
 * The manager needs to be configured properly (see the configured() method),
 * otherwise, all platform-related actions will be skipped silently.
 *
 * @see PloiManager
 * @see ForgeManager
 */
interface PlatformManager
{
    /** Add a tenant :80 vhost. */
    public function addDomain(Domain $domain): bool;

    /** Remove a tenant :80 host. */
    public function removeDomain(Domain $domain): bool;

    /** Request a certificate for a tenant host. */
    public function requestCertificate(Domain $domain): bool;

    /** Revoke a certificate for a tenant host. */
    public function revokeCertificate(Domain $domain): bool;

    /**
     * Check if the platform manager is configured properly.
     * The platform integration won't work unless this returns true.
     * When false, all platform-related actions will be skipped silently.
     *
     * @see PloiManager
     * @see ForgeManager
     */
    public function configured(): bool;

    /** Let the platform know about a tenant's database. */
    public function acknowledgeDatabase(Tenant $tenant): bool;

    /** Make the platform forget a tenant database. */
    public function forgetDatabase(Tenant $tenant): bool;
}

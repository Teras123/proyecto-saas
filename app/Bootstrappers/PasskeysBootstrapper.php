<?php

declare(strict_types=1);

namespace App\Bootstrappers;

use Illuminate\Config\Repository;
use Stancl\Tenancy\Contracts\TenancyBootstrapper;
use Stancl\Tenancy\Contracts\Tenant;

/**
 * Sets the passkey relying party ID and allowed origins to the domain of the current request.
 *
 * A passkey is created for a relying party ID (a domain), and the browser only lets the user create
 * or use it on that domain or its subdomains.
 *
 * The server also only accepts passkey requests whose origin (scheme, domain and port)
 * is in the allowed origins, e.g. https://saas.test doesn't allow https://acme.saas.test.
 *
 * Fortify sets both once on boot, from APP_URL, so they only match the central domain
 * and passkeys wouldn't work on tenant domains.
 *
 * Also makes the passkey user handle secret tenant-specific.
 */
class PasskeysBootstrapper implements TenancyBootstrapper
{
    protected ?array $original = null;

    public function __construct(
        protected Repository $config,
    ) {}

    public function bootstrap(Tenant $tenant): void
    {
        $this->original ??= [
            // E.g. 'saas.test'
            'passkeys.relying_party_id' => $this->config->get('passkeys.relying_party_id'),
            // E.g. ['https://saas.test']
            'passkeys.allowed_origins' => $this->config->get('passkeys.allowed_origins'),
            'passkeys.user_handle_secret' => $this->config->get('passkeys.user_handle_secret'),
        ];

        $this->config->set([
            // E.g. 'acme.saas.test'
            'passkeys.relying_party_id' => request()->getHost(),
            // E.g. ['https://acme.saas.test']
            'passkeys.allowed_origins' => [request()->getSchemeAndHttpHost()],
            // Additional scoping as a precaution (passkeys are already separated by the tenant domain)
            'passkeys.user_handle_secret' => $this->original['passkeys.user_handle_secret'].'|'.$tenant->getTenantKey(),
        ]);
    }

    public function revert(): void
    {
        if ($this->original !== null) {
            $this->config->set($this->original);
        }
    }
}

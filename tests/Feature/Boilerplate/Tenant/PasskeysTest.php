<?php

declare(strict_types=1);

use App\Models\Central\Domain;
use App\Models\Tenant\User;

test('passkeys are set up for the domain the tenant app is accessed on', function () {
    tenant()->createDomain(['domain' => 'acme']);
    tenant()->createDomain(['domain' => 'acme.test']);

    foreach ([Domain::domainFromSubdomain('acme'), 'acme.test'] as $domain) {
        // End tenancy so that the request initializes it on $domain
        tenancy()->end();

        $this->get("http://{$domain}/login")->assertOk();

        expect(config('passkeys.relying_party_id'))->toBe($domain);
        expect(config('passkeys.allowed_origins'))->toBe(["http://{$domain}"]);
    }
});

test('users with the same id in different tenants get different passkey user handles', function () {
    $firstTenantHandle = User::find(1)->getPasskeyUserHandle();

    tenancy()->initialize($this->createTenant());

    expect(User::find(1)->getPasskeyUserHandle())->not()->toBe($firstTenantHandle);
});

<?php

declare(strict_types=1);

use App\Models\Central\Domain;
use App\PlatformManager;
use Tests\Browser\FakePlatformManager;

test('all domains of the current tenant are shown', function () {
    $newDomain = tenant()->createDomain('newdomain.localhost');

    tenantVisit('/settings/domains')
        ->assertSeeIn('#domain-' . tenant()->primary_domain->id, tenant()->primary_domain->domain)
        ->assertSeeIn('#domain-' . $newDomain->id, $newDomain->domain);
});

test('new domains can be added', function () {
    $page = tenantVisit('/settings/domains')
        ->type('#domain', 'newdomain.localhost')
        ->click('#add-domain-button')
        ->assertNoSmoke()
        ->assertSee('added.');

    $newDomain = tenant()->domains()->firstWhere('domain', 'newdomain.localhost');

    expect($newDomain)->not()->toBeNull();

    $page->assertSeeIn('#domain-' . $newDomain->id, 'newdomain.localhost');
});

test('adding a duplicate domain shows an error', function () {
    tenant()->createDomain('newdomain.localhost');

    tenantVisit('/settings/domains')
        ->type('#domain', 'newdomain.localhost')
        ->keys('#domain', 'Enter')
        ->assertNoSmoke()
        ->assertSee('The domain has already been taken.');
});

test('fallback domain can be updated', function () {
    tenant()->createDomain('original-fallback')->makeFallback();

    tenantVisit('/settings/domains')
        ->type('#fallback-domain', 'new-fallback')
        ->click('#update-fallback-button')
        ->assertSee('updated.');

    expect(tenant()->fallback_domain->domain)->toBe('new-fallback');
});

test('updating the fallback domain to an invalid subdomain shows an error', function () {
    tenantVisit('/settings/domains')
        ->type('#fallback-domain', 'invalid subdomain')
        ->keys('#fallback-domain', 'Enter')
        ->assertNoSmoke()
        ->assertSee('The domain field format is invalid.');
});

test('a domain can be set as primary', function () {
    // Bind the (configured) fake platform manager
    // so that even the primary domain gets the dropdown menu.
    app()->bind(PlatformManager::class, FakePlatformManager::class);

    $domain = tenant()->createDomain('newdomain.localhost');

    tenantVisit('/settings/domains')
        ->assertMissing('#primary-badge-' . $domain->id)
        ->assertVisible('#dropdown-toggle-' . $domain->id)
        ->click('#dropdown-toggle-' . $domain->id)
        ->assertVisible('#make-primary-' . $domain->id)
        ->click('#make-primary-' . $domain->id)
        ->assertNoSmoke()
        ->assertVisible('#primary-badge-' . $domain->id)
        // Request certificate button is missing, which means the dropdown has closed
        ->assertMissing('#request-certificate-' . $domain->id)
        ->click('#dropdown-toggle-' . $domain->id)
        ->assertVisible('#request-certificate-' . $domain->id)
        ->assertMissing('#make-primary-' . $domain->id);

    expect($domain->fresh()->is_primary)->toBeTrue();
});

test('a non-primary non-fallback domain can be deleted', function () {
    $domain = tenant()->createDomain('newdomain.localhost');

    tenantVisit('/settings/domains')
        ->assertVisible('#dropdown-toggle-' . $domain->id)
        ->click('#dropdown-toggle-' . $domain->id)
        ->click('#delete-domain-' . $domain->id)
        ->click('#confirm-delete-domain-' . $domain->id)
        ->assertNoSmoke()
        ->assertMissing('#dropdown-toggle-' . $domain->id);

    expect(Domain::find($domain->id))->toBeNull();
});

test('delete button is not shown for primary and fallback domains', function () {
    // Bind the (configured) fake platform manager
    // so that even the primary domain gets the dropdown menu.
    app()->bind(PlatformManager::class, FakePlatformManager::class);

    $fallback = tenant()->fallback_domain;
    $primary = tenant()->createDomain('newdomain.localhost')->makePrimary();

    tenantVisit('/settings/domains')
        ->click('#dropdown-toggle-' . $primary->id)
        ->assertVisible('#request-certificate-' . $primary->id)
        ->assertMissing('#delete-domain-' . $primary->id)
        ->refresh() // Refresh the page to close the dropdown menu
        ->click('#dropdown-toggle-' . $fallback->id)
        ->assertVisible('#make-primary-' . $fallback->id)
        ->assertMissing('#delete-domain-' . $fallback->id);
});

test('primary and fallback domains have the correct badges', function () {
    $fallback = tenant()->fallback_domain;
    $primary = tenant()->createDomain('newdomain.localhost')->makePrimary();

    tenantVisit('/settings/domains')
        ->assertVisible('#primary-badge-' . $primary->id)
        ->assertVisible('#fallback-badge-' . $fallback->id);
});

test('a domain with an issued certificate shows the certificate issued badge', function () {
    $domain = tenant()->createDomain('newdomain.localhost');

    $domain->update(['certificate_status' => 'issued']);

    tenantVisit('/settings/domains')
        ->assertVisible('#issued-badge-' . $domain->id);
});

test('the dropdown toggle is hidden for domains with a pending certificate', function () {
    $domain = tenant()->createDomain('newdomain.localhost');

    $domain->update(['certificate_status' => 'pending']);

    tenantVisit('/settings/domains')
        ->assertVisible('#pending-badge-' . $domain->id)
        ->assertMissing('#dropdown-toggle-' . $domain->id);
});

test('if platform is configured, non-fallback domain dropdowns have request certificate button', function () {
    app()->bind(PlatformManager::class, FakePlatformManager::class);

    $domain = tenant()->createDomain('newdomain.localhost');

    tenantVisit('/settings/domains')
        ->click('#dropdown-toggle-' . $domain->id)
        ->assertVisible('#request-certificate-' . $domain->id);
});

test('if platform is configured and a domain has a certificate issued, revoke certificate button is shown instead of request', function () {
    // FakePlatformManager's configured() always returns true
    app()->bind(PlatformManager::class, FakePlatformManager::class);
    expect(platformManager()->configured())->toBeTrue();

    $domain = tenant()->createDomain('newdomain.localhost');
    $domain->update(['certificate_status' => 'issued']);

    tenantVisit('/settings/domains')
        ->click('#dropdown-toggle-' . $domain->id)
        ->assertVisible('#revoke-certificate-' . $domain->id)
        ->assertMissing('#request-certificate-' . $domain->id);
});

test('clicking request certificate shows certificate pending badge', function () {
    app()->bind(PlatformManager::class, FakePlatformManager::class);

    $domain = tenant()->createDomain('newdomain.localhost');

    tenantVisit('/settings/domains')
        ->assertVisible('#dropdown-toggle-' . $domain->id)
        ->click('#dropdown-toggle-' . $domain->id)
        ->assertVisible('#request-certificate-' . $domain->id)
        ->click('#request-certificate-' . $domain->id)
        ->assertNoSmoke()
        ->assertVisible('#pending-badge-' . $domain->id);

    expect($domain->fresh()->certificate_status)->toBe('pending');
});

test('clicking revoke certificate shows certificate revoked badge', function () {
    app()->bind(PlatformManager::class, FakePlatformManager::class);

    $domain = tenant()->createDomain('newdomain.localhost');
    $domain->update(['certificate_status' => 'issued']);

    tenantVisit('/settings/domains')
        ->assertMissing('#revoked-badge-' . $domain->id)
        ->assertVisible('#dropdown-toggle-' . $domain->id)
        ->click('#dropdown-toggle-' . $domain->id)
        ->assertVisible('#revoke-certificate-' . $domain->id)
        ->click('#revoke-certificate-' . $domain->id)
        ->click('#confirm-revoke-certificate-' . $domain->id)
        ->assertNoSmoke()
        ->assertVisible('#revoked-badge-' . $domain->id);

    expect($domain->fresh()->certificate_status)->toBe('revoked');
});

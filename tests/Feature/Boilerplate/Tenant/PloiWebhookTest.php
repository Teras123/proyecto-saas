<?php

declare(strict_types=1);

test('ploi webhooks update the certificate status of the tenant domain', function () {
    $domain = tenant()->createDomain('foobar.localhost');

    $this->post(route('tenant.ploi.certificate.issued'), ['status' => 'success', 'tenant' => 'foobar.localhost'])
        ->assertOk();

    expect($domain->fresh()->certificate_status)->toBe('issued');

    $this->post(route('tenant.ploi.certificate.revoked'), ['status' => 'success', 'tenant' => 'foobar.localhost'])
        ->assertOk();

    expect($domain->fresh()->certificate_status)->toBe('revoked');
});

test('ploi webhooks cannot update domains of other tenants', function () {
    $otherTenantDomain = $this->createTenant()->createDomain('foobar.localhost');

    $this->post(route('tenant.ploi.certificate.issued'), ['status' => 'success', 'tenant' => 'foobar.localhost'])
        ->assertNotFound();

    expect($otherTenantDomain->fresh()->certificate_status)->not()->toBe('issued');
});

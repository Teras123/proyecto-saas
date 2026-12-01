<?php

declare(strict_types=1);

use App\Models\Central\Tenant;
use Stancl\Tenancy\Contracts\TenantCouldNotBeIdentifiedException;
use Stancl\Tenancy\Exceptions\TenantIsPendingException;

test('exception is thrown', function () {
    $scheme = parse_url(config('app.url'), PHP_URL_SCHEME);
    // E.g. 'http://foo.localhost'
    $url = $scheme . '://' . 'foo.' . str(config('app.url'))->after('://')->toString();

    expect(fn () => $this->withoutExceptionHandling()->get($url))
        ->toThrow(TenantCouldNotBeIdentifiedException::class);
});

test('exception is handled', function () {
    $scheme = parse_url(config('app.url'), PHP_URL_SCHEME);
    // E.g. 'http://foo.localhost'
    $url = $scheme . '://' . 'foo.' . str(config('app.url'))->after('://')->toString();

    $this->get($url)->assertRedirect($scheme . '://' . config('tenancy.identification.central_domains')[0]);
});

test('pending tenant routes cannot be accessed', function () {
    $scheme = parse_url(config('app.url'), PHP_URL_SCHEME);
    $tenant = Tenant::createPending();
    $domain = $tenant->createDomain('pending.' . str(config('app.url'))->after('://')->before(':')->toString())->domain;

    expect(fn () => $this->withoutExceptionHandling()->get("{$scheme}://{$domain}"))
        ->toThrow(TenantIsPendingException::class);
});

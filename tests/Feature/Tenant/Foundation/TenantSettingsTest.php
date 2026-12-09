<?php

declare(strict_types=1);

use App\Models\Central\Tenant;
use App\Support\TenantSettings;
use Carbon\CarbonImmutable;

test('defaults apply when the tenant has no settings', function () {
    $settings = TenantSettings::current();

    expect($settings->currency)->toBe('GTQ')
        ->and($settings->timezone)->toBe('America/Guatemala')
        ->and($settings->allowNegativeStock)->toBeFalse()
        ->and($settings->allowExpiredBatches)->toBeFalse()
        ->and($settings->maxCashierDiscountPercent)->toBe(0);
});

test('defaults apply in the central context', function () {
    tenancy()->central(function () {
        expect(TenantSettings::current())->toEqual(new TenantSettings);
    });
});

test('stored settings override the defaults and missing keys keep them', function () {
    $tenant = tenant();
    assert($tenant instanceof Tenant);

    (new TenantSettings(currency: 'USD', allowNegativeStock: true, maxCashierDiscountPercent: 5))->saveTo($tenant);

    $settings = TenantSettings::for(Tenant::findOrFail($tenant->id));

    expect($settings->currency)->toBe('USD')
        ->and($settings->allowNegativeStock)->toBeTrue()
        ->and($settings->maxCashierDiscountPercent)->toBe(5)
        ->and($settings->timezone)->toBe('America/Guatemala');

    expect(TenantSettings::fromArray(['allow_expired_batches' => '1'])->allowExpiredBatches)->toBeTrue();
});

test('settings are stored in the tenant data column, without a migration', function () {
    $tenant = tenant();
    assert($tenant instanceof Tenant);

    (new TenantSettings(currency: 'USD'))->saveTo($tenant);

    expect(Tenant::findOrFail($tenant->id)->getAttribute('settings'))
        ->toMatchArray(['currency' => 'USD', 'timezone' => 'America/Guatemala']);
});

test('settings are isolated between tenants', function () {
    $tenant = tenant();
    assert($tenant instanceof Tenant);
    (new TenantSettings(currency: 'USD'))->saveTo($tenant);

    $other = $this->createTenant();

    $other->run(function () {
        expect(TenantSettings::current()->currency)->toBe('GTQ');
    });

    expect(TenantSettings::current()->currency)->toBe('USD');
});

test('invalid settings are rejected', function (array $data) {
    TenantSettings::fromArray($data);
})->throws(InvalidArgumentException::class)->with([
    'lowercase currency' => [['currency' => 'gtq']],
    'unknown timezone' => [['timezone' => 'Mars/Olympus']],
    'non boolean flag' => [['allow_negative_stock' => 'maybe']],
    'discount over 100' => [['max_cashier_discount_percent' => 150]],
    'negative discount' => [['max_cashier_discount_percent' => -1]],
]);

test('dates are localized to the tenant timezone', function () {
    $utc = CarbonImmutable::parse('2026-12-09 06:00:00', 'UTC');

    expect(TenantSettings::current()->localize($utc)->format('Y-m-d H:i'))->toBe('2026-12-09 00:00')
        ->and(TenantSettings::current()->now()->getTimezone()->getName())->toBe('America/Guatemala');
});

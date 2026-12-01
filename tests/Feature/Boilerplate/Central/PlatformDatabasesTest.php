<?php

declare(strict_types=1);

use App\Models\Central\Tenant;
use App\PlatformManager;

test('creating and deleting a tenant adds and removes its database on the platform', function () {
    $platform = $this->spy(PlatformManager::class);

    $tenant = $this->createTenant();

    $platform->shouldHaveReceived('acknowledgeDatabase')->once()->withArgs(fn ($added) => $added->is($tenant));

    $tenant->delete();

    $platform->shouldHaveReceived('forgetDatabase')->once()->withArgs(fn ($removed) => $removed->is($tenant));
});

test('databases of pending tenants are added to the platform only after the tenant is pulled', function () {
    $platform = $this->spy(PlatformManager::class);

    Tenant::createPending();

    $platform->shouldNotHaveReceived('acknowledgeDatabase');

    $tenant = $this->createTenant(); // Pulls the pending tenant

    $platform->shouldHaveReceived('acknowledgeDatabase')->once()->withArgs(fn ($added) => $added->is($tenant));
});

<?php

declare(strict_types=1);

use App\PlatformManager;

test('creating and deleting a domain adds and removes it on the platform', function () {
    $platform = $this->spy(PlatformManager::class);

    $domain = $this->createTenant()->createDomain('foobar.localhost');

    $platform->shouldHaveReceived('addDomain')->withArgs(fn ($added) => $added->is($domain));

    $domain->delete();

    $platform->shouldHaveReceived('removeDomain')->withArgs(fn ($removed) => $removed->is($domain));
});

<?php

declare(strict_types=1);

test('owners can update application info', function () {
    tenant()->update(['company' => 'foo']);

    tenantVisit('/settings/application')
        ->assertValue('#company', 'foo')
        ->type('#company', 'bar')
        ->click('#save-application-info')
        ->assertNoSmoke()
        ->assertSee('updated.');

    expect(tenant()->fresh()->company)->toBe('bar');
});

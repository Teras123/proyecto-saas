<?php

declare(strict_types=1);

use App\Models\Central\Tenant;
use App\Exceptions\EmailOccupiedException;

test('updating the admin user email also updates the tenant email', function () {
    $tenant = $this->createTenant([
        'name' => 'Super Admin',
        'email' => 'foo@admin.test',
        'password' => 'password',
    ]);

    $tenant->run(function () {
        tenant()->getAdmin()->update([
            'email' => 'bar@email.test',
        ]);
    });

    expect(Tenant::first()->email)->toBe('bar@email.test');
});

test('updating tenant email also updates the admin user email', function () {
    $tenant = $this->createTenant();

    expect($tenant->email)->toBe($tenant->getAdmin()->email);

    $tenant->update(['email' => $newEmail = 'new@email.test']);

    expect($tenant->email)
        ->toBe($newEmail)
        ->toBe($tenant->getAdmin()->email);
});

test('tenant email cannot be updated to an email of another tenant', function () {
    $tenant1 = $this->createTenant(['email' => 'tenant1@email.test']);
    $this->createTenant(['email' => 'tenant2@email.test']);
    Tenant::createPending(['email' => 'tenant0@email.test', 'name' => 'pending tenant', 'password' => 'password']);

    // Updating tenant1's email to tenant2's email throws EmailOccupiedException
    expect(fn () => $tenant1->update(['email' => 'tenant2@email.test']))->toThrow(EmailOccupiedException::class);

    // Updating tenant1's email to an email of a pending tenant throws EmailOccupiedException
    expect(fn () => $tenant1->update(['email' => 'tenant0@email.test']))->toThrow(EmailOccupiedException::class);

    // Updating tenant1's own email to the same email does not throw an exception
    expect(fn () => $tenant1->update(['email' => 'tenant1@email.test']))->not()->toThrow(EmailOccupiedException::class);
});

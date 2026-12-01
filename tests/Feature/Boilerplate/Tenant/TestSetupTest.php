<?php

declare(strict_types=1);

use App\Models\Tenant\User;
use Illuminate\Support\Facades\DB;

test('creating another tenant preserves the testing tenants fixtures and transaction', function () {
    $testingTenant = tenant();
    $user = User::factory()->create();

    // Provisioning switches to the new tenant and back to the testing tenant.
    $this->createTenant();

    expect(tenant()->is($testingTenant))->toBeTrue();
    expect(User::whereKey($user->id)->exists())->toBeTrue();
    expect(DB::connection('tenant')->transactionLevel())->toBe(1);
    expect(DB::connection('tenant')->getPdo()->inTransaction())->toBeTrue();
});

test('writes after creating another tenant are still rolled back', function () {
    $this->createTenant();

    $user = User::factory()->create();

    try {
        // Roll back explicitly so this check does not depend on a later test's order or process.
        DB::connection('tenant')->rollBack();

        expect(User::whereKey($user->id)->exists())->toBeFalse();
    } finally {
        // When isolation is broken, remove the committed row instead of contaminating later tests.
        User::whereKey($user->id)->delete();
    }
});

test('a tenant transaction rolled back by the test is not restored after creating another tenant', function () {
    DB::connection('tenant')->rollBack();

    $this->createTenant();

    expect(DB::connection('tenant')->transactionLevel())->toBe(0);
});

test('after commit callbacks wait for the commit after creating another tenant', function () {
    $this->createTenant();

    $ran = false;

    DB::transaction(function () use (&$ran) {
        DB::afterCommit(function () use (&$ran) {
            $ran = true;
        });

        expect($ran)->toBeFalse();
    });

    expect($ran)->toBeTrue();
});

test('writes after creating another tenant are rolled back at teardown', function () {
    $this->createTenant();

    User::factory()->create(['email' => 'teardown-check@example.com']);

    // The next test checks that this write was rolled back
    expect(User::where('email', 'teardown-check@example.com')->exists())->toBeTrue();
});

test('the previous test left no data or transaction behind', function () {
    expect(User::where('email', 'teardown-check@example.com')->exists())->toBeFalse();

    // Fails if the previous test's transaction is still open and holding the write lock
    User::factory()->create(['email' => 'teardown-check@example.com']);
});

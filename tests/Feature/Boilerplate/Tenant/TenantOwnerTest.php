<?php

declare(strict_types=1);

use App\Models\Tenant\User;

// The owner is the user with the lowest ID. Without an ORDER BY, databases return rows in
// no guaranteed order, so code that finds the owner must not rely on User::first().
beforeEach(function () {
    $this->owner = User::query()->orderBy('id')->first();

    // The email sorts before the owner's, so an index scan by email also returns this user first
    $this->user = User::factory()->create(['email' => '0000-user@example.test']);

    // On Postgres, updating a row writes its new version after the existing rows,
    // so unordered queries now return the other user first
    $this->owner->update(['name' => 'Updated Owner']);

    setReverseUnorderedSelects(true);
});

afterEach(function () {
    setReverseUnorderedSelects(false);
});

// SQLite returns rows in rowid (= ID) order in practice. This pragma reverses the order of
// queries without an ORDER BY, so code relying on that order fails deterministically.
// It's reset in afterEach() as a safeguard, in case the connection outlives the test.
function setReverseUnorderedSelects(bool $enabled): void
{
    $connection = (new User)->getConnection();

    if ($connection->getDriverName() === 'sqlite') {
        $connection->statement('PRAGMA reverse_unordered_selects = ' . ($enabled ? 'ON' : 'OFF'));
    }
}

// Used e.g. by the admin panel and impersonation to find the tenant's owner
test('the tenant admin is the owner', function () {
    expect(tenant()->getAdmin()->id)->toBe($this->owner->id);
});

// Guards OwnerOnly and the owner-specific user model logic
test('only the owner is the owner', function () {
    expect($this->owner->isOwner())->toBeTrue();
    expect($this->user->isOwner())->toBeFalse();
});

// Updating the tenant's email (e.g. in the admin panel) syncs it to the owner's account
test('updating the tenant email updates the owner email', function () {
    expect(tenant()->ready)->toBeTrue();

    tenant()->update(['email' => 'new-owner@example.test']);

    expect($this->owner->fresh()->email)->toBe('new-owner@example.test');
    expect($this->user->fresh()->email)->toBe('0000-user@example.test');
});

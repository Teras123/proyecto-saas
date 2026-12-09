<?php

declare(strict_types=1);

use App\Enums\Tenant\Ability;
use App\Enums\Tenant\UserRole;
use App\Models\Central\Tenant;
use App\Models\Tenant\User;
use App\Support\TenantSettings;
use Illuminate\Support\Facades\Gate;

dataset('supervisor-only abilities', [
    Ability::OverridePrice,
    Ability::CashInOut,
    Ability::VoidSale,
    Ability::CloseAnySession,
    Ability::ManageInventory,
]);

test('new users are cashiers by default', function () {
    $user = User::create(['name' => 'Ana', 'email' => 'ana@example.test', 'password' => 'password']);

    expect($user->role)->toBe(UserRole::Cashier)
        ->and($user->refresh()->role)->toBe(UserRole::Cashier);
});

test('role is not mass assignable', function () {
    $user = User::create([
        'name' => 'Ana',
        'email' => 'ana@example.test',
        'password' => 'password',
        'role' => UserRole::Supervisor->value,
    ]);

    expect($user->refresh()->role)->toBe(UserRole::Cashier);
});

test('the owner can do everything', function (Ability $ability) {
    $owner = tenant()->getAdmin();

    expect(Gate::forUser($owner)->allows($ability->value, [100]))->toBeTrue();
})->with(Ability::cases());

test('supervisors and cashiers can use the pos', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);

    expect(Gate::forUser($user)->allows(Ability::UsePos->value))->toBeTrue();
})->with(UserRole::cases());

test('supervisor-only abilities', function (Ability $ability) {
    $supervisor = User::factory()->supervisor()->create();
    $cashier = User::factory()->cashier()->create();

    expect(Gate::forUser($supervisor)->allows($ability->value))->toBeTrue()
        ->and(Gate::forUser($cashier)->allows($ability->value))->toBeFalse();
})->with('supervisor-only abilities');

test('cashier discounts are limited by the tenant setting', function () {
    $cashier = User::factory()->cashier()->create();
    $gate = Gate::forUser($cashier);

    // Default limit is 0%
    expect($gate->allows(Ability::ApplyDiscount->value, [0]))->toBeTrue()
        ->and($gate->allows(Ability::ApplyDiscount->value, ['0.01']))->toBeFalse();

    $tenant = tenant();
    assert($tenant instanceof Tenant);
    (new TenantSettings(maxCashierDiscountPercent: 10))->saveTo($tenant);

    expect($gate->allows(Ability::ApplyDiscount->value, [10]))->toBeTrue()
        ->and($gate->allows(Ability::ApplyDiscount->value, ['10.5']))->toBeFalse();
});

test('supervisors can apply any valid discount', function () {
    $gate = Gate::forUser(User::factory()->supervisor()->create());

    expect($gate->allows(Ability::ApplyDiscount->value, [100]))->toBeTrue()
        ->and($gate->allows(Ability::ApplyDiscount->value, [101]))->toBeFalse()
        ->and($gate->allows(Ability::ApplyDiscount->value, [-1]))->toBeFalse()
        ->and($gate->allows(Ability::ApplyDiscount->value, ['abc']))->toBeFalse();
});

test('central admins get no tenant abilities', function (Ability $ability) {
    $admin = tenancy()->central(fn () => createAdmin());

    expect(Gate::forUser($admin)->allows($ability->value, [0]))->toBeFalse();
})->with(Ability::cases());

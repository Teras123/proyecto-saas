<?php

declare(strict_types=1);

use App\Models\Central\Tenant;
use Illuminate\Support\Facades\Hash;

test('tenant can get created using the register route', function (bool $pending) {
    $name = str()->random(8);
    $email = strtolower($name) . '@example.com';

    $pendingTenant = $pending ? Tenant::createPending() : null;

    expect(Tenant::withoutPending()->firstWhere('email', $email))->toBeNull();

    $this->withoutExceptionHandling()->post(route('central.register.submit'), [
        'name' => $name,
        'password' => $password = str()->random(12),
        'password_confirmation' => $password,
        'company' => $name . ' Company',
        'email' => $email,
        'domain' => str()->random(8),
    ]);

    $tenant = Tenant::withoutPending()->firstWhere('email', $email);

    // The tenant got created/pulled fully
    expect($tenant)->not()->toBeNull();
    expect($tenant->ready)->toBeTrue();
    // Temporary credentials removed from the tenant
    expect($tenant->name)->toBe('');
    expect($tenant->password)->toBe('');

    if ($pending) {
        // Pending tenant pulled
        expect($tenant->id)->toBe($pendingTenant->id);
    }

    expect(Tenant::onlyPending()->count())->toBe(0);

    // Tenant admin user was created with the credentials submitted during tenant registration.
    // If the tenant was pending, the admin's dummy data was replaced with the submitted data.
    $admin = $tenant->getAdmin();
    expect($admin?->email)->toBe($email);
    expect(Hash::check($password, $admin->password))->toBeTrue();
})->with([
    'fresh tenant' => [false],
    'pulled from pool' => [true],
]);

test('tenants cannot register with an email that stripe rejects', function () {
    $name = str()->random(8);

    $this->post(route('central.register.submit'), [
        'name' => $name,
        'password' => $password = str()->random(12),
        'password_confirmation' => $password,
        'company' => $name . ' Company',
        'email' => 'john@gmailcom',
        'domain' => str()->random(8),
    ])->assertSessionHasErrors('email');

    expect(Tenant::withPending()->where('email', 'john@gmailcom')->exists())->toBeFalse();
});

test('central login route redirects the user to the login page of the correct tenant', function () {
    $tenant = $this->createTenant();

    $this->post(route('central.login.submit'), ['email' => $tenant->email])
        ->assertRedirect($tenant->route('tenant.login', ['email' => $tenant->email]));
});

test('tenant emails are stored in lowercase', function () {
    $this->post(route('central.register.submit'), [
        'name' => 'Foo',
        'password' => $password = str()->random(12),
        'password_confirmation' => $password,
        'company' => 'Foo Company',
        'email' => 'Foo@Example.com',
        'domain' => str()->random(8),
    ]);

    $tenant = Tenant::withoutPending()->firstWhere('email', 'foo@example.com');

    expect($tenant)->not()->toBeNull();
    expect($tenant->getAdmin()->email)->toBe('foo@example.com');

    // The central login page finds the tenant regardless of the entered email's casing
    $this->post(route('central.login.submit'), ['email' => 'FOO@example.com'])
        ->assertRedirect($tenant->route('tenant.login', ['email' => $tenant->email]));
});

test('registering tenants using the central register page is rate limited correctly', function (bool $debugMode) {
    config(['app.debug' => $debugMode]);

    $getCredentials = fn () => [
        'name' => $name = str()->random(8),
        'password' => $password = str()->random(12),
        'password_confirmation' => $password,
        'company' => $name . ' Company',
        'email' => $name . '@example.com',
        'domain' => str()->random(8),
    ];

    // Create a tenant using the central register route (will always succeed)
    $this->post(route('central.register.submit'), $getCredentials());

    // Try creating a second tenant under one minute (should fail unless debug mode is enabled)
    $response = $this->post(route('central.register.submit'), $getCredentials());

    if ($debugMode) {
        // OK, redirecting to the tenant app
        $response->assertRedirect();
    } else {
        // Rate limited, should show the "too many requests" error page
        $response->assertStatus(429);
    }
})->with([
    [false],
    [true],
]);

<?php

declare(strict_types=1);

use App\Models\Central\Admin;
use App\Models\Central\Tenant;
use Illuminate\Support\Facades\Hash;

test('admins can log in via the admin login page', function () {
    $admin = Admin::create([
        'name' => $name = str()->random(8),
        'email' => $name . '@test.com',
        'password' => Hash::make($name),
    ]);

    expect(auth('admin')->check())->toBeFalse();

    centralVisit('/admin/login')
        ->assertVisible('#email')
        ->assertVisible('#password')
        ->type('#email', $admin->email)
        ->type('#password', $name) // name is also the password
        ->click('#login-button')
        ->assertNoSmoke()
        ->assertPathIs('/admin/tenants');

    expect(auth('admin')->check())->toBeTrue();
});

test('tenants can be created using the register page', function () {
    centralVisit('/register')
        ->type('#name', 'foo bar')
        ->type('#company', 'foo bar company')
        ->type('#email', 'test@acme.test')
        ->type('#password', 'password123')
        ->type('#password_confirmation', 'password123')
        ->type('#domain', 'foobar')
        ->click('#submit-button')
        ->assertNoSmoke()
        // User redirected to the tenant's dashboard
        ->assertPathBeginsWith('/dashboard')
        // The user is logged in using impersonation, but the impersonation banner should not be shown
        ->assertDontSee('Impersonating tenant');

    expect(Tenant::where('email', 'test@acme.test')->exists())->toBeTrue();
});

test('tenant owners can use the central login page to access the tenant app', function () {
    $tenant = $this->createTenant();

    centralVisit('/login')
        ->type('#email', $tenant->email)
        ->click('#submit-button')
        ->assertNoSmoke()
        // User redirected to the tenant app's /login with the email prefilled
        ->assertQueryStringHas('email', $tenant->email)
        ->assertValue('email', $tenant->email);
});

test('admins can log out', function () {
    logInAsAdmin();

    centralVisit('/')
        ->click('#logout-button')
        ->assertNoSmoke()
        ->assertVisible('#admin-login-link');

    expect(auth('admin')->check())->toBeFalse();
});

test('admins can log out using the mobile menu', function () {
    logInAsAdmin();

    centralVisit('/')->on()->mobile()
        ->click('#mobile-menu-button')
        ->click('#mobile-logout-button')
        ->assertNoSmoke()
        ->assertMissing('#mobile-logout-button')
        ->assertPathIs('/');

    expect(auth('admin')->check())->toBeFalse();
});

test('the admin login page can be opened from the navigation menu', function () {
    centralVisit('/')
        ->click('#admin-login-link')
        ->assertNoSmoke()
        ->assertPathIs('/admin/login');
});

test('the admin login page can be opened from the mobile menu', function () {
    centralVisit('/')->on()->mobile()
        ->click('#mobile-menu-button')
        ->click('#mobile-admin-login-link')
        ->assertNoSmoke()
        ->assertPathIs('/admin/login');
});

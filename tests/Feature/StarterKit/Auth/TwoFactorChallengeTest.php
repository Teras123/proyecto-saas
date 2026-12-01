<?php

declare(strict_types=1);

use App\Models\Tenant\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());
});

test('two factor challenge redirects to login when not authenticated', function () {
    $response = $this->get(route('tenant.two-factor.login'));

    $response->assertRedirect(route('tenant.login'));
});

test('two factor challenge can be rendered', function () {
    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $this->post(route('tenant.login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('tenant.two-factor.login'));
});

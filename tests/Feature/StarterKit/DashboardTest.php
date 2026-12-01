<?php

declare(strict_types=1);

use App\Models\Tenant\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('tenant.dashboard'));
    $response->assertRedirect(route('tenant.login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('tenant.dashboard'));
    $response->assertOk();
});

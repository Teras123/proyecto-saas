<?php

use App\Models\Tenant\User;

test('confirm password screen can be rendered', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('tenant.password.confirm'));

    $response->assertOk();
});

<?php

declare(strict_types=1);

use App\Models\Tenant\User;

test('only owner can view application settings', function () {
    $owner = tenant()->getAdmin();

    $this->actingAs($owner)->get(route('tenant.settings.application'))
        ->assertSuccessful();

    $mortal = User::factory()->create();

    session()->flush();

    $this->actingAs($mortal)->get(route('tenant.settings.application'))
        ->assertForbidden();
});

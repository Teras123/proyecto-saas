<?php

declare(strict_types=1);

test('non-owners cannot access routes with the CheckSubscription middleware if the tenants subscription has expired', function () {
    tenant()->update(['trial_ends_at' => now()->subDay()]);

    $user = createTenantUser();
    $post = $user->posts()->create(['title' => 'foo', 'body' => 'bar']);

    foreach ([
        '/posts',
        '/posts/create',
        '/posts/' . $post->id,
    ] as $path) {
        tenantVisit($path, user: $user)
            ->assertSee('Application subscription expired.');
    }
});

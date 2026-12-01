<?php

declare(strict_types=1);

use App\Models\Central\Admin;
use Illuminate\Support\Facades\URL;

test('impersonationUrl appends query parameters to the URL when provided', function () {
    $tenant = $this->createTenant();
    $user = $tenant->getAdmin();

    // With query parameters
    $queryParameters = ['foo' => '123', 'bar' => '456'];
    $url = $tenant->impersonationUrl($user->id, queryParameters: $queryParameters);

    expect($url)->toEndWith('?foo=123&bar=456');

    // Without query parameters
    $url = $tenant->impersonationUrl($user->id);

    expect(parse_url($url, PHP_URL_QUERY))->toBeNull();
});

test('returnFromImpersonation with a valid signed URL logs in the admin and redirects to the tenants index', function () {
    $admin = Admin::create([
        'name' => 'admin',
        'email' => 'admin@admin.test',
        'password' => 'password',
    ]);

    $url = URL::temporarySignedRoute(
        'admin.return-from-impersonation',
        now()->addHour(),
        ['admin_id' => $admin->id],
    );

    $this->withoutExceptionHandling()
        ->get($url)
        ->assertRedirect(route('admin.tenants.index'));

    expect(auth('admin')->id())->toBe($admin->id);

    // Expired -- should abort with 401
    $url = URL::temporarySignedRoute(
        'admin.return-from-impersonation',
        now()->subSecond(),
        ['admin_id' => $admin->id],
    );

    $this->withExceptionHandling()
        ->get($url)
        ->assertStatus(401);
});

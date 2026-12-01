<?php

declare(strict_types=1);

use App\Models\Central\Admin;
use Illuminate\Support\Facades\URL;
use Stancl\Tenancy\Features\UserImpersonation;

function startImpersonating(array $queryParameters = [])
{
    $token = tenancy()->impersonate(tenant(), tenant()->getAdmin()->id, route('tenant.dashboard'), 'web')->token;

    return test()->get(route('tenant.impersonation.impersonate', ['token' => $token, ...$queryParameters]));
}

test('dismissing the banner stops impersonation without logging out', function () {
    startImpersonating();

    expect(UserImpersonation::isImpersonating())->toBeTrue();
    expect(auth()->check())->toBeTrue();

    $this->post(route('tenant.impersonation.dismiss'));

    expect(UserImpersonation::isImpersonating())->toBeFalse();
    expect(auth()->check())->toBeTrue();
});

test('impersonating with the login_only query parameter does not store the impersonation session', function () {
    startImpersonating(queryParameters: ['login_only' => 1]);

    expect(UserImpersonation::isImpersonating())->toBeFalse();
    expect(auth()->check())->toBeTrue();
});

test('stopping impersonation redirects to the admin return URL', function () {
    $admin = Admin::create([
        'name' => 'admin',
        'email' => 'admin@admin.test',
        'password' => 'password',
    ]);

    $adminReturnUrl = URL::temporarySignedRoute(
        'admin.return-from-impersonation',
        now()->addHour(),
        [
            'admin_id' => $admin->id,
        ],
    );

    startImpersonating(queryParameters: ['admin_return_url' => $adminReturnUrl])
        ->assertSessionHas('admin_return_url', $adminReturnUrl);

    expect(UserImpersonation::isImpersonating())->toBeTrue();

    $this->post(route('tenant.impersonation.stop'))
        ->assertRedirect($adminReturnUrl);

    expect(UserImpersonation::isImpersonating())->toBeFalse();

    // End tenancy before following the redirect so that auth() reads from the central session
    tenancy()->end();
    $this->get($adminReturnUrl);

    expect(auth('admin')->check())->toBeTrue();
});

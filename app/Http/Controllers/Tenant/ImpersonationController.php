<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use Stancl\Tenancy\Features\UserImpersonation;

class ImpersonationController
{
    public function impersonate($token)
    {
        $response = UserImpersonation::makeResponse($token);

        // When impersonating from the onboarding flow,
        // we don't want to show the impersonation banner
        // shown based on UserImpersonation::isImpersonating(),
        // so we stop impersonating here, without logging out.
        if (request()->query('login_only') == 1) {
            UserImpersonation::stopImpersonating(logout: false);
        } else {
            // Store the return URL so that the admin can be logged back in after stopping impersonation
            session()->put('admin_return_url', request()->query('admin_return_url'));
        }

        return $response;
    }

    public function dismissBanner()
    {
        UserImpersonation::stopImpersonating(logout: false);

        return back();
    }

    public function stopImpersonating()
    {
        UserImpersonation::stopImpersonating();

        return redirect(session('admin_return_url'));
    }
}

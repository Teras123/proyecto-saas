<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Filament\Auth\Http\Responses\LogoutResponse as BaseLogoutResponse;

class FilamentLogoutResponse extends BaseLogoutResponse
{
    public function toResponse($request): RedirectResponse
    {
        if (tenancy()->initialized) {
            return redirect()->route('tenant.home');
        }

        return parent::toResponse($request);
    }
}

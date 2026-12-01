<?php

declare(strict_types=1);

namespace App\Http\Controllers\Central;

use App\Models\Central\Tenant;
use Illuminate\Http\Request;

class LoginTenantController
{
    public function show()
    {
        return view('central.login');
    }

    public function submit(Request $request)
    {
        $request->merge(['email' => $request->string('email')->lower()->value()]);

        $request->validate([
            'email' => 'exists:tenants',
        ]);

        /** @var Tenant $tenant */
        $tenant = Tenant::withoutPending()->where('email', $request->post('email'))->firstOrFail();

        return redirect($tenant->route('tenant.login', ['email' => $tenant->email]));
    }
}

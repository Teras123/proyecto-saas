<?php

declare(strict_types=1);

namespace App\Http\Controllers\Central;

use App\Actions\CreateTenantAction;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class RegisterTenantController
{
    use ValidatesRequests;

    public function show()
    {
        return view('central.register', [
            'centralDomain' => config('tenancy.identification.central_domains')[0],
        ]);
    }

    public function submit(Request $request)
    {
        $request->merge(['email' => $request->string('email')->lower()->value()]);

        $data = $request->validate([
            'domain' => [
                'required',
                'string',
                'unique:domains',
                Rule::notIn(config('saas.reserved_subdomains')),
                'regex:/^[A-Za-z0-9-]+$/',
            ],
            'company' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            // Stripe rejects some emails that the plain email rule accepts (e.g. john@gmailcom)
            'email' => 'required|email:strict|max:255|unique:tenants',
            'password' => 'required|string|confirmed|max:255',
        ]);

        $data['password'] = Hash::make($data['password']);

        $domain = $data['domain'];
        unset($data['domain']);

        $tenant = (new CreateTenantAction)($data, $domain);

        // Impersonate the admin user created by the CreateTenantAdmin job
        // Add the login_only query parameter to keep the impersonation banner hidden
        return redirect($tenant->impersonationUrl($tenant->getAdmin()->id, queryParameters: ['login_only' => 1]));
    }
}

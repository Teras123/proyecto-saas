<?php

declare(strict_types=1);

namespace App\Filament\Central\Resources\Tenants\Pages;

use App\Filament\Central\Resources\Tenants\TenantResource;
use App\Actions\CreateTenantAction;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CreateTenant extends CreateRecord
{
    protected static string $resource = TenantResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $data['email'] = strtolower($data['email']);
        $data['password'] = Hash::make($data['password']);

        $domain = $data['domain'];
        unset($data['domain']);

        return (new CreateTenantAction)($data, $domain);
    }

    protected function getFormValidationRules(): array
    {
        return [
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
        ];
    }

    protected function getFormValidationMessages(): array
    {
        return [
            'domain.regex' => 'The subdomain may only contain letters, numbers, and dashes.',
            'domain.unique' => 'This subdomain is already taken.',
            'domain.not_in' => 'This subdomain is reserved and cannot be used.',
            'email.unique' => 'A tenant with this email already exists.',
            'password.confirmed' => 'The password confirmation does not match.',
        ];
    }
}

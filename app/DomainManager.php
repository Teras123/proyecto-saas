<?php

declare(strict_types=1);

namespace App;

use App\Models\Central\Domain;
use App\Models\Central\Tenant;
use App\Rules\ValidCustomDomain;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class DomainManager
{
    public static function getDomains(Tenant $tenant): Collection
    {
        return $tenant->domains->sortBy('created_at')->sortByDesc('is_fallback');
    }

    public static function domainValidationRules(Tenant $tenant): array
    {
        return [
            'domain' => [
                'required',
                'string',
                'unique:central.domains',
                'regex:/^[A-Za-z0-9]+[A-Za-z0-9.-]+[A-Za-z0-9]+$/',
                'regex:/\\./', // Must contain a dot
                new ValidCustomDomain($tenant),
            ],
        ];
    }

    public static function fallbackValidationRules(Domain $oldFallback): array
    {
        return [
            'domain' => [
                'required',
                'string',
                Rule::unique('central.domains')->ignoreModel($oldFallback),
                'regex:/^[A-Za-z0-9-]+$/',
                Rule::notIn(config('saas.reserved_subdomains')),
            ],
        ];
    }

    public static function createDomain(string $domain, Tenant $tenant): Domain
    {
        return $tenant->createDomain($domain);
    }

    public static function storeFallback(string $domain, Tenant $tenant)
    {
        $fallback = $tenant->fallback_domain;

        if ($domain === $fallback->domain) {
            return;
        }

        $fallback->update(['domain' => $domain]);
    }

    public static function makePrimary(Domain $domain)
    {
        $domain->makePrimary();
    }

    public static function delete(Domain $domain)
    {
        $domain->delete();
    }
}

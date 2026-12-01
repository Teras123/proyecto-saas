<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\Central\Tenant;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class ValidCustomDomain implements ValidationRule
{
    public function __construct(
        protected Tenant $tenant
    ) {}

    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $centralDomain = config('tenancy.identification.central_domains')[0];

        if ($centralDomain !== 'localhost' && Str::endsWith($value, $centralDomain)) {
            $fail($attribute.' must be a custom domain.');
        }

        // This is only an issue when using localhost as central domain. Other cases are handled above.
        if (Str::endsWith($value, '.localhost') && $this->tenant->fallback_domain->domain === Str::before($value, '.localhost')) {
            $fail('Localhost domain conflicts with the current fallback domain.');
        }

        if (platformManager()->configured()) {
            // Check if the domain points to our app.
            // Use a dummy subdomain instead of the central domain to avoid issues with Cloudflare proxy.
            // The wildcard subdomain record can't be proxied, so it returns the actual server IP.
            $domainPointsToServer = gethostbyname($value) === gethostbyname('tenancyipcheck.' . $centralDomain);

            if (! $domainPointsToServer) {
                $fail("Domain '{$value}' must point to the server's IP address.");
            }
        } elseif (app()->isProduction()) {
            $fail('Platform not configured.');
        }
    }
}

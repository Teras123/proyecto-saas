<?php

declare(strict_types=1);

namespace App\Models\Central;

use App\BillingManager;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasPending;
use Laravel\Cashier\Billable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Stancl\Tenancy\Database\Contracts\TenantWithDatabase;
use App\Exceptions\EmailOccupiedException;
use Illuminate\Support\Carbon;
use App\Models\Tenant\User;
use Illuminate\Support\Str;
use App\Exceptions\NoPrimaryDomainException;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property-read Domain|null $primary_domain
 * @property-read Domain|null $fallback_domain
 * @property-read bool $on_active_subscription
 * @property-read bool $can_use_app
 * @property-read null|true $ready
 * @property-read string $password
 * @property-read string $company
 * @property-read string $tenancy_db_name
 * @property-read ?Carbon $trial_ends_at
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase,
        HasDomains,
        HasPending,
        Billable,
        HasFactory;

    protected $casts = [
        'trial_ends_at' => 'datetime',
    ];

    public static function booted(): void
    {
        static::updating(function (self $tenant) {
            // Preventing tenants from updating their email to an email that's
            // already used by another tenant is already enforced by the email
            // column's unique constraint, but this makes the behavior more
            // clearly defined and allows throwing a custom exception that
            // can be handled better.
            if (array_key_exists('email', $tenant->getDirty()) &&
                static::withPending()
                    ->where('email', $tenant->email)
                    ->where('id', '!=', $tenant->id)
                    ->exists()) {
                throw new EmailOccupiedException;
            }
        });

        static::updated(function (self $model) {
            if ($model->ready && array_key_exists('email', $model->getChanges())) {
                if ($model->hasStripeId()) {
                    $model->updateStripeCustomer([
                        'email' => $model->email,
                    ]);
                }

                $model->run(function ($tenant) {
                    $user = $tenant->getAdmin();
                    $user::withoutEvents(fn () => $user->update(['email' => $tenant->email]));
                });
            }
        });
    }

    public static function getCustomColumns(): array
    {
        return [
            'id',
            'email',
            'stripe_id',
            'pm_type',
            'pm_last_four',
            'trial_ends_at',
        ];
    }

    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        // Resolve pending tenants in route model binding regardless of the
        // tenancy.pending.include_in_queries config. Routes that shouldn't
        // be used with pending tenants abort explicitly (e.g. tenant edit).
        return parent::resolveRouteBindingQuery($query->withPending(), $value, $field);
    }

    public static function getPendingAttributes(array $attributes): array
    {
        return [
            'name' => $name = Str::random(),
            'email' => $name . '@example.com',
            'password' => Str::random(),
        ];
    }

    public function primary_domain(): HasOne
    {
        return $this->hasOne(Domain::class)->where('is_primary', true);
    }

    public function fallback_domain(): HasOne
    {
        return $this->hasOne(Domain::class)->where('is_fallback', true);
    }

    public function route($route, $parameters = []): string
    {
        $domain = $this->primary_domain?->domain;

        if (! $domain) {
            throw new NoPrimaryDomainException;
        }

        $parts = explode('.', $domain);

        if (count($parts) === 1) { // If subdomain
            $domain = Domain::domainFromSubdomain($domain);
        }

        return tenant_route($domain, $route, $parameters);
    }

    public function impersonationUrl(int $user_id, string $routeName = 'tenant.dashboard', ?array $queryParameters = null): string
    {
        $token = tenancy()->impersonate(
            $this,
            $user_id,
            $this->route($routeName),
            'web',
        )->token;

        $url = $this->route('tenant.impersonation.impersonate', ['token' => $token]);

        return $queryParameters ? ($url . '?' . http_build_query($queryParameters)) : $url;
    }

    /**
     * Get the tenant's subscription plan name.
     */
    public function getPlanNameAttribute(): ?string
    {
        if ($subscription = $this->subscription()) {
            // A price removed from saas.plans has no name
            return config('saas.plans')[$subscription->stripe_price] ?? "Legacy plan ({$subscription->stripe_price})";
        }

        return null;
    }

    /**
     * Is the tenant actively subscribed (not on grace period).
     */
    public function getOnActiveSubscriptionAttribute(): bool
    {
        return $this->subscribed() && ! $this->subscription()->canceled();
    }

    /**
     * Can the tenant use the application (is on trial or subscription).
     */
    public function getCanUseAppAttribute(): bool
    {
        return $this->onTrial() || $this->subscribed();
    }

    public function getAdmin(): ?User
    {
        // The admin (owner) is the user with the lowest ID. The explicit order matters: without ORDER BY,
        // the database may return rows in any order. E.g. on Postgres, an updated row is often returned
        // after the other rows, and with RLS, the policy's WHERE clause can make Postgres return rows
        // in index order (e.g. by email).
        return $this->run(fn () => User::query()->orderBy('id')->first());
    }

    public function getCreditBalance(bool $returnFormatted = true, bool $uppercaseCurrency = false): array|string
    {
        $tenantCanUseStripe = BillingManager::tenantCanUseStripe($this);

        $latestTransaction = $tenantCanUseStripe ? $this->balanceTransactions()->first() : null;
        $amount = $latestTransaction?->ending_balance ?? 0;
        $currency = $latestTransaction?->currency ?? config('cashier.currency');

        // The ending balance of the latest transaction shows the tenant's *balance*.
        // If the balance is positive, the tenant owes us money (= accrued subscription
        // cost). If the balance is negative, they have an extra credit applied that
        // will be used to cover their future balance.
        // Therefore, the balance is essentially opposite of any applied credit, and as
        // such we negate (*(-1)) the value when showing the tenant's remaining credit.
        $amount *= -1;
        $credit = number_format($amount / 100, 2);

        if ($returnFormatted) {
            return $credit . ' ' . strtoupper($currency);
        }

        return [
            'currency' => $uppercaseCurrency ? strtoupper($currency) : $currency,
            'credit' => $credit,
        ];
    }
}

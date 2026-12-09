<?php

declare(strict_types=1);

namespace App\Auth;

use App\Enums\Tenant\Ability;
use App\Enums\Tenant\UserRole;
use App\Models\Tenant\User;
use App\Support\TenantSettings;
use Brick\Math\BigNumber;
use Brick\Math\Exception\MathException;
use Illuminate\Support\Facades\Gate;

/**
 * Authorization rules of the tenant app.
 *
 * - The tenant owner can do everything (Gate::before).
 * - Supervisors can do everything listed below.
 * - Cashiers can sell and apply discounts up to TenantSettings::$maxCashierDiscountPercent.
 *
 * Abilities only accept tenant users; central admins (App\Models\Central\Admin) are always denied.
 * Callbacks take `mixed $user` because Laravel passes whatever user the guard resolved, it doesn't filter by type.
 */
final class TenantGates
{
    public static function register(): void
    {
        Gate::before(static function (mixed $user): ?bool {
            return $user instanceof User && $user->isOwner() ? true : null;
        });

        Gate::define(Ability::UsePos->value, static fn (mixed $user): bool => $user instanceof User);

        Gate::define(Ability::ApplyDiscount->value, static function (mixed $user, mixed $percent = null): bool {
            if (! $user instanceof User || ! ($percent instanceof BigNumber || is_int($percent) || is_string($percent))) {
                return false;
            }

            try {
                $percent = BigNumber::of($percent);
            } catch (MathException) {
                return false;
            }

            if ($percent->isNegative() || $percent->isGreaterThan(100)) {
                return false;
            }

            return $user->hasRole(UserRole::Supervisor)
                || ! $percent->isGreaterThan(TenantSettings::current()->maxCashierDiscountPercent);
        });

        foreach ([
            Ability::OverridePrice,
            Ability::CashInOut,
            Ability::VoidSale,
            Ability::CloseAnySession,
            Ability::ManageInventory,
        ] as $ability) {
            Gate::define($ability->value, static fn (mixed $user): bool => $user instanceof User && $user->hasRole(UserRole::Supervisor));
        }
    }
}

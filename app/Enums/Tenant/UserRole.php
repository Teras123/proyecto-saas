<?php

declare(strict_types=1);

namespace App\Enums\Tenant;

/**
 * Role of a tenant user. The owner (first user of the tenant, see User::isOwner())
 * is not a role: it is granted every ability through Gate::before.
 */
enum UserRole: string
{
    case Supervisor = 'supervisor';
    case Cashier = 'cashier';

    public function label(): string
    {
        return match ($this) {
            self::Supervisor => 'Supervisor',
            self::Cashier => 'Cajero',
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Enums\Tenant;

/**
 * Tenant Gate abilities. Use the enum (e.g. Gate::allows(Ability::UsePos)) instead of raw strings.
 */
enum Ability: string
{
    case UsePos = 'use-pos';
    case ApplyDiscount = 'apply-discount';
    case OverridePrice = 'override-price';
    case CashInOut = 'cash-in-out';
    case VoidSale = 'void-sale';
    case CloseAnySession = 'close-any-session';
    case ManageInventory = 'manage-inventory';
}

<?php

declare(strict_types=1);

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\BigNumber;
use Brick\Math\RoundingMode;

/**
 * Exact decimal arithmetic for money and quantities. Floats are never accepted.
 *
 * Values are stored in the database as decimal strings (Eloquent `decimal:N` casts)
 * and converted with these helpers before any calculation.
 */
final class Decimal
{
    public const int MONEY_SCALE = 2;

    public const int QUANTITY_SCALE = 4;

    public const RoundingMode ROUNDING = RoundingMode::HalfUp;

    /** Exact value, no rounding. */
    public static function of(BigNumber|int|string $value): BigDecimal
    {
        return BigDecimal::of($value);
    }

    /** Money rounded to 2 decimals, half up. */
    public static function money(BigNumber|int|string $value): BigDecimal
    {
        return BigDecimal::of($value)->toScale(self::MONEY_SCALE, self::ROUNDING);
    }

    /** Stock quantity rounded to 4 decimals, half up. */
    public static function quantity(BigNumber|int|string $value): BigDecimal
    {
        return BigDecimal::of($value)->toScale(self::QUANTITY_SCALE, self::ROUNDING);
    }

    /** Money as a string ready to be stored, e.g. "12.50". */
    public static function moneyString(BigNumber|int|string $value): string
    {
        return (string) self::money($value);
    }

    /** Quantity as a string ready to be stored, e.g. "1.2500". */
    public static function quantityString(BigNumber|int|string $value): string
    {
        return (string) self::quantity($value);
    }

    /** The given percentage of an amount, rounded as money. */
    public static function percentOf(BigNumber|int|string $amount, BigNumber|int|string $percent): BigDecimal
    {
        return self::money(BigDecimal::of($amount)->multipliedBy($percent)->dividedBy(100, self::MONEY_SCALE + 4, self::ROUNDING));
    }
}

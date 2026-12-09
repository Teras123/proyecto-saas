<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Central\Tenant;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Business settings of a tenant (currency, timezone, stock rules, discount limits).
 *
 * Stored in the tenant's `settings` attribute (the `data` JSON column of the central
 * `tenants` table, no migration needed). Missing keys fall back to the defaults, so
 * tenants created before a setting existed keep working.
 */
final readonly class TenantSettings
{
    public const string ATTRIBUTE = 'settings';

    /** @var array{currency: string, timezone: string, allow_negative_stock: bool, allow_expired_batches: bool, max_cashier_discount_percent: int} */
    public const array DEFAULTS = [
        'currency' => 'GTQ',
        'timezone' => 'America/Guatemala',
        'allow_negative_stock' => false,
        'allow_expired_batches' => false,
        'max_cashier_discount_percent' => 0,
    ];

    public function __construct(
        public string $currency = self::DEFAULTS['currency'],
        public string $timezone = self::DEFAULTS['timezone'],
        public bool $allowNegativeStock = self::DEFAULTS['allow_negative_stock'],
        public bool $allowExpiredBatches = self::DEFAULTS['allow_expired_batches'],
        public int $maxCashierDiscountPercent = self::DEFAULTS['max_cashier_discount_percent'],
    ) {
        if (preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            throw new InvalidArgumentException("Invalid currency code [{$currency}].");
        }

        if (! in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            throw new InvalidArgumentException("Invalid timezone [{$timezone}].");
        }

        if ($maxCashierDiscountPercent < 0 || $maxCashierDiscountPercent > 100) {
            throw new InvalidArgumentException('The cashier discount limit must be between 0 and 100.');
        }
    }

    /** Settings of the current tenant, or the defaults in the central context. */
    public static function current(): self
    {
        $tenant = tenant();

        return $tenant instanceof Tenant ? self::for($tenant) : new self;
    }

    public static function for(Tenant $tenant): self
    {
        $stored = $tenant->getAttribute(self::ATTRIBUTE);

        return self::fromArray(is_array($stored) ? $stored : []);
    }

    /** @param  array<array-key, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $data = array_merge(self::DEFAULTS, $data);

        return new self(
            currency: self::string($data['currency']),
            timezone: self::string($data['timezone']),
            allowNegativeStock: self::bool($data['allow_negative_stock']),
            allowExpiredBatches: self::bool($data['allow_expired_batches']),
            maxCashierDiscountPercent: self::int($data['max_cashier_discount_percent']),
        );
    }

    /** @return array{currency: string, timezone: string, allow_negative_stock: bool, allow_expired_batches: bool, max_cashier_discount_percent: int} */
    public function toArray(): array
    {
        return [
            'currency' => $this->currency,
            'timezone' => $this->timezone,
            'allow_negative_stock' => $this->allowNegativeStock,
            'allow_expired_batches' => $this->allowExpiredBatches,
            'max_cashier_discount_percent' => $this->maxCashierDiscountPercent,
        ];
    }

    /** Persists these settings on the tenant (only the `settings` attribute is written). */
    public function saveTo(Tenant $tenant): void
    {
        $tenant->setAttribute(self::ATTRIBUTE, $this->toArray());
        $tenant->save();
    }

    /** A date in the tenant's timezone, for display. Dates are always stored in UTC. */
    public function localize(CarbonInterface $date): CarbonImmutable
    {
        return CarbonImmutable::instance($date)->setTimezone($this->timezone);
    }

    /** The current date and time in the tenant's timezone. */
    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone);
    }

    private static function string(mixed $value): string
    {
        if (! is_string($value)) {
            throw new InvalidArgumentException('Expected a string setting value.');
        }

        return $value;
    }

    private static function bool(mixed $value): bool
    {
        $bool = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        if ($bool === null) {
            throw new InvalidArgumentException('Expected a boolean setting value.');
        }

        return $bool;
    }

    private static function int(mixed $value): int
    {
        if (! is_int($value) && ! (is_string($value) && ctype_digit($value))) {
            throw new InvalidArgumentException('Expected an integer setting value.');
        }

        return (int) $value;
    }
}

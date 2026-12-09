<?php

declare(strict_types=1);

namespace App\Enums\Tenant\Pharmacy;

enum StockMovementType: string
{
    case Entry = 'entry';
    case Exit = 'exit';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Entry => 'Entrada',
            self::Exit => 'Salida',
            self::Adjustment => 'Ajuste',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Entry => 'success',
            self::Exit => 'danger',
            self::Adjustment => 'warning',
        };
    }

    /**
     * Signed stock delta for a quantity entered by the user.
     * Entries and exits take a positive quantity; adjustments take the signed delta itself.
     */
    public function delta(int $quantity): int
    {
        return match ($this) {
            self::Entry => $quantity,
            self::Exit => -$quantity,
            self::Adjustment => $quantity,
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}

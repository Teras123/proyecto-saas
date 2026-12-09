<?php

declare(strict_types=1);

use App\Support\Decimal;
use Brick\Math\BigDecimal;

test('money is rounded to 2 decimals half up', function (string $input, string $expected) {
    expect(Decimal::moneyString($input))->toBe($expected);
})->with([
    ['1.005', '1.01'],
    ['1.004', '1.00'],
    ['2.675', '2.68'], // 2.67 with floats
    ['-1.005', '-1.01'], // half up rounds away from zero
    ['10', '10.00'],
    ['0.1', '0.10'],
]);

test('quantities are rounded to 4 decimals half up', function (string $input, string $expected) {
    expect(Decimal::quantityString($input))->toBe($expected);
})->with([
    ['1.23455', '1.2346'],
    ['1.23454', '1.2345'],
    ['3', '3.0000'],
    ['-0.00005', '-0.0001'],
]);

test('arithmetic is exact where floats are not', function () {
    expect((string) Decimal::of('0.1')->plus('0.2'))->toBe('0.3')
        ->and(Decimal::moneyString(Decimal::of('19.99')->multipliedBy(3)))->toBe('59.97');
});

test('percentages are rounded as money', function () {
    expect((string) Decimal::percentOf('133.33', 12))->toBe('16.00')
        ->and((string) Decimal::percentOf('10.05', '12.5'))->toBe('1.26')
        ->and((string) Decimal::percentOf(100, 0))->toBe('0.00');
});

test('helpers return BigDecimal instances with the expected scale', function () {
    expect(Decimal::money(5))->toBeInstanceOf(BigDecimal::class)
        ->and(Decimal::money(5)->getScale())->toBe(Decimal::MONEY_SCALE)
        ->and(Decimal::quantity(5)->getScale())->toBe(Decimal::QUANTITY_SCALE);
});

test('invalid numbers are rejected', function () {
    Decimal::money('abc');
})->throws(Brick\Math\Exception\NumberFormatException::class);

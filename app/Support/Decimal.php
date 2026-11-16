<?php

namespace App\Support;

final class Decimal
{
    public static function kg(string|int|float $value): string
    {
        return bcadd((string) $value, '0', 3);
    }

    public static function sum(iterable $values, int $scale = 3): string
    {
        $sum = '0';
        foreach ($values as $value) {
            $sum = bcadd($sum, (string) $value, $scale);
        }

        return bcadd($sum, '0', $scale);
    }

    public static function format(string|int|float|null $value, int $decimals = 2): string
    {
        return number_format((float) ($value ?? 0), $decimals, ',', '.');
    }

    public static function money(string|int|float|null $value): string
    {
        return 'Rp '.self::format($value, 0);
    }

    public static function saleTotal(string $quantity, string $price): string
    {
        return bcadd(bcmul($quantity, $price, 5), '0.005', 2);
    }
}

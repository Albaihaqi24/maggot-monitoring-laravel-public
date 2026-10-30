<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class Clock
{
    public static function localNow(): CarbonImmutable
    {
        return CarbonImmutable::now(config('maggot.timezone'));
    }

    public static function inputNow(): string
    {
        return self::localNow()->format('Y-m-d\TH:i');
    }

    public static function utc(string $local): CarbonImmutable
    {
        return CarbonImmutable::parse($local, config('maggot.timezone'))->utc();
    }

    public static function display(?CarbonInterface $date): string
    {
        return $date?->toImmutable()->timezone(config('maggot.timezone'))->translatedFormat('d M Y, H:i').' WIB';
    }

    /** @return array{0:CarbonImmutable,1:CarbonImmutable} */
    public static function month(string $month): array
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $month, config('maggot.timezone'));

        return [$start->utc(), $start->addMonth()->utc()];
    }
}

<?php

namespace Weboldalnet\WebshopPickup\Support;

use Illuminate\Support\Carbon;

/**
 * Magyar munkaszüneti napok (Mt. 102. §): január 1., március 15., nagypéntek, húsvét (vasárnap, hétfő), május 1.,
 * pünkösd (vasárnap, hétfő), augusztus 20., október 23., november 1., december 24–26. A december 24. 2025 óta
 * munkaszüneti nap. Az áthelyezett munkanapokat és a további szünnapokat az admin a naptárban adja meg
 * (PickupDay::is_working_day). A lista a `config('webshop-pickup.holidays')`-ben megadott meghívható osztállyal cserélhető (más országra).
 */
final class HungarianHolidays
{
    /** @var array<int, array<string, true>> év => ['ÉÉÉÉ-HH-NN' => true] */
    private static array $cache = [];

    public static function isHoliday(Carbon $date): bool
    {
        return isset(self::forYear((int) $date->year)[$date->format('Y-m-d')]);
    }

    /** @return array<string, true> */
    public static function forYear(int $year): array
    {
        if (isset(self::$cache[$year])) {
            return self::$cache[$year];
        }

        // saját lista: meghívható osztály neve (a config:cache miatt nem closure)
        $custom = config('webshop-pickup.holidays');
        if (is_string($custom) && class_exists($custom)) {
            $custom = app($custom);
        }
        if (is_callable($custom)) {
            $dates = (array) $custom($year);
        } else {
            $easter = self::easterSunday($year);
            $dates = [
                "$year-01-01", "$year-03-15", "$year-05-01", "$year-08-20", "$year-10-23", "$year-11-01",
                "$year-12-25", "$year-12-26",
                $easter->copy()->subDays(2)->format('Y-m-d'),  // nagypéntek
                $easter->format('Y-m-d'),
                $easter->copy()->addDay()->format('Y-m-d'),     // húsvéthétfő
                $easter->copy()->addDays(49)->format('Y-m-d'),  // pünkösdvasárnap
                $easter->copy()->addDays(50)->format('Y-m-d'),  // pünkösdhétfő
            ];
            if ($year >= 2025) {
                $dates[] = "$year-12-24";
            }
        }

        return self::$cache[$year] = array_fill_keys($dates, true);
    }

    /** Húsvétvasárnap (Gergely-naptár, anonim algoritmus) — a calendar kiterjesztés nélkül is. */
    public static function easterSunday(int $year): Carbon
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($year, $month, $day)->startOfDay();
    }

    /** Teszteknek. */
    public static function flush(): void
    {
        self::$cache = [];
    }
}

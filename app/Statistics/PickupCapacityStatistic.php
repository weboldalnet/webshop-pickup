<?php

namespace Weboldalnet\WebshopPickup\Statistics;

use Illuminate\Support\Carbon;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatContext;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatistic;
use Weboldalnet\WebshopPickup\Models\PickupLocation;
use Weboldalnet\WebshopPickup\Services\PickupCalendar;

/**
 * A napi kapacitás átlagos kihasználtsága helyenként: az időszak nyitvatartási napjain a foglalt egységek a napi
 * kapacitás százalékában (az átvételi nap szerint).
 */
class PickupCapacityStatistic extends WebshopStatistic
{
    public function key(): string
    {
        return 'pickup-capacity';
    }

    public function title(): string
    {
        return 'Napi kapacitás kihasználtsága';
    }

    public function hint(): ?string
    {
        return 'Átlag az átvételi napokon (nyitvatartási nap), helyenként';
    }

    public function chart(): string
    {
        return self::CHART_BAR;
    }

    public function format(): string
    {
        return self::FORMAT_PERCENT;
    }

    public function sort(): int
    {
        return 37;
    }

    public function data(WebshopStatContext $context): array
    {
        $calendar = new PickupCalendar();
        $from = $context->period->from->copy()->startOfDay();
        $to = $context->period->to->copy()->startOfDay();
        $result = [];

        foreach (PickupLocation::active()->get() as $location) {
            $used = $calendar->usedUnitsBetween($location, $from, $to);
            $ratios = [];
            for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
                if (!$location->hoursFor((int) $date->dayOfWeekIso)) {
                    continue;
                }
                $capacity = $calendar->capacityFor($location, $date);
                if ($capacity > 0) {
                    $ratios[] = min(1.5, ($used[$date->format('Y-m-d')] ?? 0) / $capacity);
                }
            }
            if ($ratios) {
                $result[$location->name] = round(array_sum($ratios) / count($ratios) * 100, 1);
            }
        }

        return ['labels' => array_keys($result), 'values' => array_values($result)];
    }
}

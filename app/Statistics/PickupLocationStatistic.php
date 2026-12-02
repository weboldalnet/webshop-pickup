<?php

namespace Weboldalnet\WebshopPickup\Statistics;

use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatContext;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatistic;
use Weboldalnet\WebshopPickup\Models\PickupLocation;
use Weboldalnet\WebshopPickup\Models\PickupReservation;

/** Átvétel helyenként: az időszak rendelései (aktív foglalások) a választott átvételi hely szerint. */
class PickupLocationStatistic extends WebshopStatistic
{
    public function key(): string
    {
        return 'pickup-by-location';
    }

    public function title(): string
    {
        return 'Átvétel helyenként';
    }

    public function hint(): ?string
    {
        return 'A rendelés leadásának ideje szerint';
    }

    public function sort(): int
    {
        return 35;
    }

    public function data(WebshopStatContext $context): array
    {
        $orderIds = $context->validOrders()->pluck('id')->all();
        if (!$orderIds) {
            return ['labels' => [], 'values' => []];
        }

        $counts = PickupReservation::active()->whereIn('order_id', $orderIds)
            ->selectRaw('location_id, count(*) as cnt')->groupBy('location_id')->pluck('cnt', 'location_id');
        $names = PickupLocation::whereIn('id', $counts->keys())->pluck('name', 'id');

        $result = [];
        foreach ($counts as $locationId => $count) {
            $result[(string) ($names[$locationId] ?? '#' . $locationId)] = (int) $count;
        }
        arsort($result);

        return ['labels' => array_keys($result), 'values' => array_values($result)];
    }
}

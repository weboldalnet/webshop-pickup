<?php

namespace Weboldalnet\WebshopPickup\Statistics;

use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatContext;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatistic;
use Weboldalnet\WebshopPickup\Models\PickupLocation;
use Weboldalnet\WebshopPickup\Models\PickupReservation;

/** Az idősávok népszerűsége: rendelések száma átvételi idősávonként. */
class PickupSlotStatistic extends WebshopStatistic
{
    public function key(): string
    {
        return 'pickup-by-slot';
    }

    public function title(): string
    {
        return 'Átvételi idősávok népszerűsége';
    }

    public function chart(): string
    {
        return self::CHART_COLUMN;
    }

    public function sort(): int
    {
        return 36;
    }

    public function data(WebshopStatContext $context): array
    {
        $orderIds = $context->validOrders()->pluck('id')->all();
        if (!$orderIds) {
            return ['labels' => [], 'values' => []];
        }

        $counts = PickupReservation::active()->whereIn('order_id', $orderIds)
            ->selectRaw('slot, count(*) as cnt')->groupBy('slot')->orderBy('slot')->pluck('cnt', 'slot');

        return [
            'labels' => $counts->keys()->map(fn ($slot) => PickupLocation::slotLabel((string) $slot))->all(),
            'values' => $counts->values()->map(fn ($v) => (int) $v)->all(),
        ];
    }
}

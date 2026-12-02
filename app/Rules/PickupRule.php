<?php

namespace Weboldalnet\WebshopPickup\Rules;

use Weboldalnet\WebshopAiDefault\Exceptions\WebshopCheckoutException;
use Weboldalnet\WebshopAiDefault\Extensions\WebshopRule;
use Weboldalnet\WebshopAiDefault\Models\WebshopOrder;
use Weboldalnet\WebshopPickup\Models\PickupLocation;
use Weboldalnet\WebshopPickup\Models\PickupReservation;
use Weboldalnet\WebshopPickup\Services\PickupCalendar;
use Weboldalnet\WebshopPickup\Support\PickupSelection;

/**
 * Az átvétel a rendelésen (2026-11-27):
 *  - orderExtraData: „Átvétel: <hely> · <nap> · <idősáv>” — a visszaigazoló oldalon, a levelekben, az adminban; és
 *    csak az adminnak a nap telítettsége („9 / 10 egység foglalt”);
 *  - onOrderCreating: a foglalás a rendelés tranzakciójában, a hely sorának zárolásával. Két egyszerre leadott
 *    rendelés így sorban fut, és a második már látja az elsőt: ha nem fér el, a rendelés visszagörgetődik, a vásárló
 *    a nap mezőjénél kap hibát.
 */
class PickupRule extends WebshopRule
{
    /** Ennyi százalék fölött az admin-értesítő „majdnem betelt” figyelmeztetést ír. */
    private const WARNING_RATIO = 0.8;

    public function orderExtraData(array $data, array $cart): array
    {
        $selection = PickupSelection::fromData($data);
        if (!$selection) {
            return [];
        }

        $calendar = new PickupCalendar();
        $capacity = $calendar->capacityFor($selection->location, $selection->date);
        $used = $calendar->usedUnits($selection->location, $selection->date) + $calendar->cartUnits($cart);
        $warning = $capacity > 0 && $used >= $capacity * self::WARNING_RATIO;

        return [
            'pickup' => [
                'label' => __('webshop-pickup::pickup.extra.label'),
                'value' => $selection->label(),
                'data' => [
                    'location_id' => $selection->location->id,
                    'date' => $selection->date->format('Y-m-d'),
                    'slot' => $selection->slot,
                ],
            ],
            'pickup_capacity' => [
                'label' => __('webshop-pickup::pickup.extra.capacity_label'),
                'value' => __($warning ? 'webshop-pickup::pickup.extra.capacity_warning' : 'webshop-pickup::pickup.extra.capacity_value', [
                    'used' => rtrim(rtrim(number_format($used, 2, ',', ''), '0'), ','),
                    'capacity' => $capacity,
                ]),
                'admin_only' => true,
            ],
        ];
    }

    public function onOrderCreating(WebshopOrder $order, array $data, array $cart): void
    {
        $selection = PickupSelection::fromData($data);
        if (!$selection) {
            return;
        }

        // a hely sorának zárolása: az egy helyre beérkező rendelések foglalása sorban fut
        $location = PickupLocation::whereKey($selection->location->id)->lockForUpdate()->first();
        $calendar = new PickupCalendar();
        $units = $calendar->cartUnits($cart);
        $date = $selection->date;

        if ($units > 0 && $calendar->usedUnits($location, $date) + $units > $calendar->capacityFor($location, $date) + 0.0001) {
            throw new WebshopCheckoutException(__('webshop-pickup::pickup.day.became_full'), PickupSelection::FIELD_DATE);
        }
        if (!$calendar->isSlotAvailable($location, $date, $selection->slot)) {
            throw new WebshopCheckoutException(__('webshop-pickup::pickup.slot.not_available'), PickupSelection::FIELD_SLOT);
        }

        PickupReservation::create([
            'order_id' => $order->id,
            'location_id' => $location->id,
            'pickup_date' => $date->format('Y-m-d'),
            'slot' => $selection->slot,
            'units' => $units,
            'status' => PickupReservation::STATUS_ACTIVE,
        ]);
    }
}

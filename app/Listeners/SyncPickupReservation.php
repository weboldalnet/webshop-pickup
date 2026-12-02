<?php

namespace Weboldalnet\WebshopPickup\Listeners;

use Weboldalnet\WebshopAiDefault\Events\WebshopOrderStatusChanged;
use Weboldalnet\WebshopAiDefault\Models\WebshopOrder;
use Weboldalnet\WebshopPickup\Models\PickupReservation;

/**
 * A foglalás követi a rendelés állapotát (2026-11-27): lemondáskor és sikertelen fizetéskor (beleértve a
 * félbehagyott online rendelések ütemezett lemondását) felszabadul, visszaállított rendelésnél újra aktív.
 */
class SyncPickupReservation
{
    private const RELEASING = [WebshopOrder::STATUS_CANCELLED, WebshopOrder::STATUS_FAILED];

    public function handle(WebshopOrderStatusChanged $event): void
    {
        $reservation = PickupReservation::where('order_id', $event->order->id)->first();
        if (!$reservation) {
            return;
        }

        $status = in_array($event->to, self::RELEASING, true)
            ? PickupReservation::STATUS_RELEASED
            : PickupReservation::STATUS_ACTIVE;

        if ($reservation->status !== $status) {
            $reservation->update(['status' => $status]);
        }
    }
}

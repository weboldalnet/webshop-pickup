<?php

namespace Weboldalnet\WebshopPickup\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminExtendedController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Weboldalnet\WebshopAiDefault\Models\WebshopOrder;
use Weboldalnet\WebshopPickup\Models\PickupLocation;
use Weboldalnet\WebshopPickup\Models\PickupReservation;
use Weboldalnet\WebshopPickup\Services\PickupCalendar;
use Weboldalnet\WebshopPickup\Support\PickupSelection;

/**
 * Webshop › Gyártási lista: egy nap átvételei helyenként és idősávonként, a tételekkel és a termékmezőkkel (pl. a
 * tortára kért felirat), nyomtatható; termékenkénti összesítővel. Innen módosítható egy rendelés átvétele is
 * (telefonos kérésre).
 */
class PickupProductionController extends AdminExtendedController
{
    public function index(Request $request)
    {
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date'))
            ? Carbon::createFromFormat('Y-m-d', $request->query('date'))->startOfDay()
            : now()->startOfDay();
        $locations = PickupLocation::orderBy('sort_order')->orderBy('id')->get();
        $locationId = (int) $request->query('location');

        $reservations = PickupReservation::active()
            ->with(['order.items', 'location'])
            ->whereDate('pickup_date', $date->format('Y-m-d'))
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId))
            ->get()
            ->filter(fn ($reservation) => $reservation->order !== null)
            ->sortBy(fn ($reservation) => sprintf('%05d|%s|%010d', $reservation->location->sort_order ?? 0, $reservation->slot, $reservation->order_id));

        // termékenként (a termékmezők szerint külön sor: két különböző feliratú torta két sor)
        $totals = [];
        foreach ($reservations as $reservation) {
            foreach ($reservation->order->items as $item) {
                $key = $item->product_name . '|' . $item->optionsDescription();
                $totals[$key] ??= ['name' => $item->product_name, 'options' => $item->optionsDescription(), 'quantity' => 0];
                $totals[$key]['quantity'] += (int) $item->quantity;
            }
        }
        ksort($totals);

        return view('webshop-pickup::admin.production', [
            'date' => $date,
            'dateLabel' => PickupSelection::dateLabel($date),
            'locations' => $locations,
            'locationId' => $locationId,
            'groups' => $reservations->groupBy(fn ($reservation) => $reservation->location->name ?? '—'),
            'totals' => array_values($totals),
        ]);
    }

    public function edit(PickupReservation $reservation)
    {
        $reservation->load(['order', 'location']);

        return view('webshop-pickup::admin.reservation', [
            'reservation' => $reservation,
            'locations' => PickupLocation::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    /**
     * Az átvétel módosítása (telefonos kérésre): hely, nap, idősáv. Az admin dönt, ezért a kapacitás túllépése nem
     * tiltott, csak figyelmeztetés; a rendelés-extra (levelek, admin) is frissül.
     */
    public function update(Request $request, PickupReservation $reservation)
    {
        $data = $request->validate([
            'location_id' => 'required|integer',
            'pickup_date' => 'required|date_format:Y-m-d',
            'slot' => ['required', 'regex:/^\d{2}:\d{2}-\d{2}:\d{2}$/'],
        ], ['slot.regex' => 'Az idősáv ÓÓ:PP-ÓÓ:PP alakú legyen, pl. 11:00-13:00.']);

        $location = PickupLocation::findOrFail($data['location_id']);
        $date = Carbon::createFromFormat('Y-m-d', $data['pickup_date'])->startOfDay();

        $reservation->update(['location_id' => $location->id, 'pickup_date' => $date->format('Y-m-d'), 'slot' => $data['slot']]);

        $order = WebshopOrder::find($reservation->order_id);
        if ($order && WebshopOrder::supportsExtraData()) {
            $extra = (array) ($order->extra_data ?? []);
            $selection = new PickupSelection($location, $date, $data['slot']);
            $extra['pickup'] = [
                'label' => __('webshop-pickup::pickup.extra.label'),
                'value' => $selection->label(),
                'data' => ['location_id' => $location->id, 'date' => $date->format('Y-m-d'), 'slot' => $data['slot']],
            ];
            $order->update(['extra_data' => $extra]);
        }

        $calendar = new PickupCalendar();
        $over = $calendar->usedUnits($location, $date) > $calendar->capacityFor($location, $date);

        return redirect()
            ->route('admin.webshop.pickup.production.index', ['date' => $date->format('Y-m-d'), 'location' => $location->id])
            ->with($over ? 'error' : 'success', $over
                ? 'Az átvétel módosítva, de a nap így túllépi a napi kapacitást.'
                : 'Az átvétel módosítva.');
    }
}

<?php

namespace Weboldalnet\WebshopPickup\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminExtendedController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Weboldalnet\WebshopPickup\Models\PickupDay;
use Weboldalnet\WebshopPickup\Models\PickupLocation;
use Weboldalnet\WebshopPickup\Services\PickupCalendar;

/**
 * Webshop › Átvételi naptár: a hónap napjai egy helyen (foglalt / kapacitás, zárva, ünnepnap), és a naptár-kivételek
 * (zárva, áthelyezett munkanap vagy szünnap, napi kapacitás-felülírás).
 */
class PickupCalendarController extends AdminExtendedController
{
    public function index(Request $request)
    {
        $locations = PickupLocation::orderBy('sort_order')->orderBy('id')->get();
        $location = $locations->firstWhere('id', (int) $request->query('location')) ?? $locations->first();
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))
            ? Carbon::createFromFormat('Y-m-d', $request->query('month') . '-01')->startOfDay()
            : now()->startOfMonth();

        $days = [];
        if ($location) {
            $calendar = new PickupCalendar();
            $last = $month->copy()->endOfMonth()->startOfDay();
            $used = $calendar->usedUnitsBetween($location, $month, $last);
            $overrides = PickupDay::whereBetween('date', [$month->format('Y-m-d'), $last->format('Y-m-d')])
                ->where(fn ($q) => $q->whereNull('location_id')->orWhere('location_id', $location->id))
                ->get()
                ->groupBy(fn ($day) => $day->date->format('Y-m-d'));

            for ($date = $month->copy(); $date->lte($last); $date->addDay()) {
                $key = $date->format('Y-m-d');
                $dayOverrides = $overrides->get($key, collect());
                $days[] = [
                    'date' => $date->copy(),
                    'open' => (bool) $location->hoursFor((int) $date->dayOfWeekIso),
                    'closed' => $dayOverrides->contains('is_closed', true),
                    'working' => $calendar->isWorkingDay($date->copy(), $location->id),
                    'capacity' => $calendar->capacityFor($location, $date->copy()),
                    'used' => $used[$key] ?? 0.0,
                    'notes' => $dayOverrides->pluck('note')->filter()->implode(' · '),
                ];
            }
        }

        return view('webshop-pickup::admin.calendar', [
            'locations' => $locations,
            'location' => $location,
            'month' => $month,
            'days' => $days,
            'overrides' => PickupDay::with('location')->whereDate('date', '>=', now()->startOfMonth())->orderBy('date')->limit(200)->get(),
        ]);
    }

    public function storeDay(Request $request)
    {
        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'location_id' => 'nullable|integer',
            'is_closed' => 'nullable|boolean',
            'is_working_day' => 'nullable|in:,0,1',
            'capacity' => 'nullable|integer|min:0|max:100000',
            'note' => 'nullable|string|max:255',
        ]);

        $locationId = !empty($data['location_id']) && PickupLocation::whereKey($data['location_id'])->exists() ? (int) $data['location_id'] : null;
        $workingDay = ($data['is_working_day'] ?? '') === '' ? null : (bool) $data['is_working_day'];

        PickupDay::updateOrCreate(
            ['date' => $data['date'], 'location_id' => $locationId],
            [
                'is_closed' => $request->boolean('is_closed'),
                'is_working_day' => $workingDay,
                'capacity' => $data['capacity'] ?? null,
                'note' => $data['note'] ?? null,
            ]
        );

        return back()->with('success', 'A nap beállítása mentve.');
    }

    public function destroyDay(PickupDay $day)
    {
        $day->delete();

        return back()->with('success', 'A nap kivétele törölve.');
    }
}

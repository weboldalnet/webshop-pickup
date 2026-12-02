<?php

namespace Weboldalnet\WebshopPickup\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminExtendedController;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Weboldalnet\WebshopPickup\Models\PickupLocation;
use Weboldalnet\WebshopPickup\Models\PickupReservation;

/** Webshop › Átvételi helyek: név, cím, nyitvatartás naponta, idősávok, kapacitás. */
class PickupLocationController extends AdminExtendedController
{
    public const WEEKDAYS = [1 => 'Hétfő', 'Kedd', 'Szerda', 'Csütörtök', 'Péntek', 'Szombat', 'Vasárnap'];

    public function index()
    {
        return view('webshop-pickup::admin.locations.index', [
            'locations' => PickupLocation::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function create()
    {
        return view('webshop-pickup::admin.locations.edit', ['location' => null, 'weekdays' => self::WEEKDAYS]);
    }

    public function store(Request $request)
    {
        $location = PickupLocation::create($this->validated($request, null));

        return redirect()->route('admin.webshop.pickup.locations.edit', $location)->with('success', 'Átvételi hely létrehozva.');
    }

    public function edit(PickupLocation $location)
    {
        return view('webshop-pickup::admin.locations.edit', ['location' => $location, 'weekdays' => self::WEEKDAYS]);
    }

    public function update(Request $request, PickupLocation $location)
    {
        $location->update($this->validated($request, $location));

        return redirect()->route('admin.webshop.pickup.locations.edit', $location)->with('success', 'Átvételi hely mentve.');
    }

    public function destroy(PickupLocation $location)
    {
        // foglalással rendelkező helyet nem törlünk (a rendelések hivatkoznak rá): kikapcsolni lehet
        if (PickupReservation::where('location_id', $location->id)->exists()) {
            return back()->with('error', 'Ehhez a helyhez már van rendelés, ezért nem törölhető. Kapcsold ki (Aktív), és nem lesz választható.');
        }
        $location->delete();

        return redirect()->route('admin.webshop.pickup.locations.index')->with('success', 'Átvételi hely törölve.');
    }

    private function validated(Request $request, ?PickupLocation $location): array
    {
        $request->merge(['slug' => Str::slug((string) ($request->input('slug') ?: $request->input('name')))]);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => ['required', 'string', 'max:100', Rule::unique((new PickupLocation())->getConnectionName() . '.' . (new PickupLocation())->getTable(), 'slug')->ignore($location?->id)],
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'daily_capacity' => 'nullable|integer|min:0|max:100000',
            'slot_capacity' => 'nullable|integer|min:1|max:100000',
            'note' => 'nullable|string|max:2000',
            'sort_order' => 'nullable|integer|min:0|max:100000',
            'hours' => 'array',
            'hours.*.open' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'hours.*.close' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'slots' => 'array',
            'slots.*.from' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'slots.*.to' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
        ], [
            'slug.unique' => 'Ez a rövid név már foglalt.',
            'hours.*.open.regex' => 'A nyitás ÓÓ:PP alakú legyen.',
            'hours.*.close.regex' => 'A zárás ÓÓ:PP alakú legyen.',
            'slots.*.from.regex' => 'Az idősáv eleje ÓÓ:PP alakú legyen.',
            'slots.*.to.regex' => 'Az idősáv vége ÓÓ:PP alakú legyen.',
        ]);

        $hours = [];
        foreach (array_keys(self::WEEKDAYS) as $day) {
            $row = $request->input("hours.$day", []);
            $open = $row['open'] ?? null;
            $close = $row['close'] ?? null;
            $hours[$day] = empty($row['closed']) && $open && $close && $open < $close ? ['open' => $open, 'close' => $close] : null;
        }

        $slots = collect($request->input('slots', []))
            ->filter(fn ($slot) => !empty($slot['from']) && !empty($slot['to']) && $slot['from'] < $slot['to'])
            ->map(fn ($slot) => ['from' => $slot['from'], 'to' => $slot['to']])
            ->sortBy('from')
            ->values()
            ->all();

        return [
            'name' => $data['name'],
            'slug' => $data['slug'],
            'address' => $data['address'] ?? null,
            'phone' => $data['phone'] ?? null,
            'opening_hours' => $hours,
            'slots' => $slots,
            'daily_capacity' => $data['daily_capacity'] ?? null,
            'slot_capacity' => $data['slot_capacity'] ?? null,
            'note' => $data['note'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}

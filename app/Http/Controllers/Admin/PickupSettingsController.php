<?php

namespace Weboldalnet\WebshopPickup\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminExtendedController;
use Illuminate\Http\Request;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;
use Weboldalnet\WebshopPickup\Models\PickupLocation;
use Weboldalnet\WebshopPickup\Support\PickupSettings;

/** Webshop › Átvétel beállításai: a modul kapcsolója és alapértékei. */
class PickupSettingsController extends AdminExtendedController
{
    public function index()
    {
        return view('webshop-pickup::admin.settings', [
            'settings' => [
                'enabled' => PickupSettings::enabled(),
                'lead_days' => PickupSettings::defaultLeadDays(),
                'capacity' => PickupSettings::defaultCapacity(),
                'units' => PickupSettings::defaultUnits(),
                'cutoff' => PickupSettings::cutoffTime(),
                'horizon' => PickupSettings::horizonDays(),
                'change_deadline' => PickupSettings::changeDeadlineDays(),
            ],
            'locationCount' => PickupLocation::active()->count(),
            // a „fizetés átvételkor”-höz a személyes átvétel és a helyszíni fizetés kapcsolója kell
            'onSiteReady' => WebshopSettingsService::getBool('site_checkout_payment_on_site_enabled')
                && WebshopSettingsService::getBool('site_checkout_shipping_pickup_enabled'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'lead_days' => 'required|integer|min:0|max:60',
            'capacity' => 'required|integer|min:0|max:100000',
            'units' => 'required|numeric|min:0|max:1000',
            'cutoff' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'horizon' => 'required|integer|min:7|max:365',
            'change_deadline' => 'required|integer|min:0|max:30',
        ], [
            'cutoff.regex' => 'A rendelési határidő ÓÓ:PP alakú legyen, pl. 14:00.',
        ]);

        if ($request->boolean('enabled') && !PickupLocation::active()->exists()) {
            return back()->withInput()->withErrors(['enabled' => 'Bekapcsolás előtt vegyél fel legalább egy aktív átvételi helyet.']);
        }

        WebshopSettingsService::save([
            PickupSettings::ENABLED => $request->boolean('enabled') ? '1' : '0',
            PickupSettings::DEFAULT_LEAD_DAYS => (string) $data['lead_days'],
            PickupSettings::DEFAULT_CAPACITY => (string) $data['capacity'],
            PickupSettings::DEFAULT_UNITS => (string) $data['units'],
            PickupSettings::CUTOFF_TIME => (string) ($data['cutoff'] ?? ''),
            PickupSettings::HORIZON_DAYS => (string) $data['horizon'],
            PickupSettings::CHANGE_DEADLINE_DAYS => (string) $data['change_deadline'],
        ]);

        return redirect()->route('admin.webshop.pickup.settings.index')->with('success', 'Az átvétel beállításai mentve.');
    }
}

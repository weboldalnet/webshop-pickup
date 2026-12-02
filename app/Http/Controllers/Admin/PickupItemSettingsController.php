<?php

namespace Weboldalnet\WebshopPickup\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminExtendedController;
use Illuminate\Http\Request;
use Weboldalnet\WebshopAiDefault\Models\WebshopCategory;
use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;
use Weboldalnet\WebshopPickup\Models\PickupItemSetting;
use Weboldalnet\WebshopPickup\Support\PickupSettings;

/**
 * Előrendelési idő és kapacitás-egység kategóriánként és termékenként (a termék felülírja a kategóriát, a kategória
 * az alapértéket). Üres mező = örökli.
 */
class PickupItemSettingsController extends AdminExtendedController
{
    public function index(Request $request)
    {
        $settings = PickupItemSetting::all()->groupBy('scope')->map(fn ($rows) => $rows->keyBy('scope_id'));
        $products = WebshopProduct::query()
            ->when($request->query('search'), fn ($q, $search) => $q->where('name', 'ILIKE', '%' . $search . '%'))
            ->when($request->query('category_id'), fn ($q, $categoryId) => $q->where('category_id', (int) $categoryId))
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return view('webshop-pickup::admin.items', [
            'categories' => WebshopCategory::orderBy('sort_order')->orderBy('name_singular')->get(),
            'products' => $products,
            'categorySettings' => $settings->get(PickupItemSetting::SCOPE_CATEGORY, collect()),
            'productSettings' => $settings->get(PickupItemSetting::SCOPE_PRODUCT, collect()),
            'defaultLeadDays' => PickupSettings::defaultLeadDays(),
            'defaultUnits' => PickupSettings::defaultUnits(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'items' => 'array',
            'items.*.*.lead_days' => 'nullable|integer|min:0|max:60',
            'items.*.*.capacity_units' => 'nullable|numeric|min:0|max:1000',
        ], [
            'items.*.*.lead_days.*' => 'Az előrendelési idő 0 és 60 közötti egész szám legyen.',
            'items.*.*.capacity_units.*' => 'A kapacitás-egység 0 és 1000 közötti szám legyen.',
        ]);

        foreach ([PickupItemSetting::SCOPE_CATEGORY, PickupItemSetting::SCOPE_PRODUCT] as $scope) {
            foreach ((array) $request->input("items.$scope", []) as $id => $row) {
                $lead = ($row['lead_days'] ?? '') === '' ? null : (int) $row['lead_days'];
                $units = ($row['capacity_units'] ?? '') === '' ? null : (float) str_replace(',', '.', (string) $row['capacity_units']);
                if ($lead === null && $units === null) {
                    PickupItemSetting::where('scope', $scope)->where('scope_id', (int) $id)->delete();
                    continue;
                }
                PickupItemSetting::updateOrCreate(
                    ['scope' => $scope, 'scope_id' => (int) $id],
                    ['lead_days' => $lead, 'capacity_units' => $units]
                );
            }
        }

        return back()->with('success', 'Az előrendelési idők mentve.');
    }
}

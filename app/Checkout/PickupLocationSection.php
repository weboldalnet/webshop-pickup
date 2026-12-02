<?php

namespace Weboldalnet\WebshopPickup\Checkout;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutContext;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSection;
use Weboldalnet\WebshopPickup\Models\PickupLocation;
use Weboldalnet\WebshopPickup\Support\PickupSelection;

/**
 * 1. lépés: „Hol veszed át?” — átvételi helyek kártyákon. Előválasztás: a korábbi beküldés, a landoló
 * (?atvetel=<slug>, munkamenetben megjegyezve), egyetlen hely esetén az. A szakasz a szállítási módot is
 * személyes átvételre állítja (rejtett rádió a pénztár JS-ének, prepare() a szervernek).
 */
class PickupLocationSection extends WebshopCheckoutSection
{
    public function key(): string
    {
        return 'pickup_location';
    }

    public function view(): string
    {
        return 'webshop-pickup::checkout.location';
    }

    public function region(): string
    {
        return self::REGION_LEFT;
    }

    public function sort(): int
    {
        return 1;
    }

    public function stepTitle(): ?string
    {
        return __('webshop-pickup::pickup.location.title');
    }

    public function viewData(WebshopCheckoutContext $context): array
    {
        $locations = PickupLocation::active()->get();
        $selected = (int) old(PickupSelection::FIELD_LOCATION, session(PickupSelection::SESSION_LOCATION, 0));
        if (!$locations->contains('id', $selected)) {
            $selected = $locations->count() === 1 ? (int) $locations->first()->id : 0;
        }

        return ['pickupLocations' => $locations, 'pickupSelectedLocation' => $selected];
    }

    public function prepare(Request $request, WebshopCheckoutContext $context): void
    {
        $request->merge(['shipping_method' => 'pickup']);
    }

    public function rules(Request $request, WebshopCheckoutContext $context): array
    {
        return [
            PickupSelection::FIELD_LOCATION => [
                'required', 'integer',
                Rule::in(PickupLocation::active()->pluck('id')->all()),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            PickupSelection::FIELD_LOCATION . '.required' => __('webshop-pickup::pickup.location.required'),
            PickupSelection::FIELD_LOCATION . '.integer' => __('webshop-pickup::pickup.location.invalid'),
            PickupSelection::FIELD_LOCATION . '.in' => __('webshop-pickup::pickup.location.invalid'),
        ];
    }
}

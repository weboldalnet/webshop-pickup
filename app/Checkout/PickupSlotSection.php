<?php

namespace Weboldalnet\WebshopPickup\Checkout;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutContext;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSection;
use Weboldalnet\WebshopPickup\Models\PickupLocation;
use Weboldalnet\WebshopPickup\Services\PickupCalendar;
use Weboldalnet\WebshopPickup\Support\PickupSelection;

/**
 * 3. lépés: „Melyik idősávban?” — a hely sávjai a választott napon (a nyitvatartáson belül, betelt állapottal).
 */
class PickupSlotSection extends WebshopCheckoutSection
{
    public function key(): string
    {
        return 'pickup_slot';
    }

    public function view(): string
    {
        return 'webshop-pickup::checkout.slot';
    }

    public function region(): string
    {
        return self::REGION_LEFT;
    }

    public function sort(): int
    {
        return 3;
    }

    public function stepTitle(): ?string
    {
        return __('webshop-pickup::pickup.slot.title');
    }

    public function viewData(WebshopCheckoutContext $context): array
    {
        return ['pickupSelectedSlot' => (string) old(PickupSelection::FIELD_SLOT, '')];
    }

    public function rules(Request $request, WebshopCheckoutContext $context): array
    {
        return [
            PickupSelection::FIELD_SLOT => [
                'required', 'string', 'max:20',
                function (string $attribute, mixed $value, \Closure $fail) use ($request) {
                    $location = PickupLocation::active()->whereKey((int) $request->input(PickupSelection::FIELD_LOCATION))->first();
                    $date = (string) $request->input(PickupSelection::FIELD_DATE);
                    // hely és nap nélkül azok hibája szól
                    if (!$location || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !is_string($value)) {
                        return;
                    }
                    if (!(new PickupCalendar())->isSlotAvailable($location, Carbon::createFromFormat('Y-m-d', $date), $value)) {
                        $fail(__('webshop-pickup::pickup.slot.not_available'));
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [PickupSelection::FIELD_SLOT . '.required' => __('webshop-pickup::pickup.slot.required')];
    }
}

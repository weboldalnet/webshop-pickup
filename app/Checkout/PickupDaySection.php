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
 * 2. lépés: „Melyik napon?” — naptár a választott hely napjaival (nem rendelhető / választható / betelt / ma),
 * magyarázó dobozok (legkorábbi nap és miért, betelt napok). A naptárt a JS tölti a hely és a hónap szerint.
 */
class PickupDaySection extends WebshopCheckoutSection
{
    public function key(): string
    {
        return 'pickup_day';
    }

    public function view(): string
    {
        return 'webshop-pickup::checkout.day';
    }

    public function region(): string
    {
        return self::REGION_LEFT;
    }

    public function sort(): int
    {
        return 2;
    }

    public function stepTitle(): ?string
    {
        return __('webshop-pickup::pickup.day.title');
    }

    public function viewData(WebshopCheckoutContext $context): array
    {
        $calendar = new PickupCalendar();
        $lead = $calendar->cartLeadDays($context->items);

        return [
            'pickupLead' => $lead,
            'pickupEarliest' => $calendar->earliestDate($lead['days']),
            'pickupSelectedDate' => (string) old(PickupSelection::FIELD_DATE, ''),
        ];
    }

    public function rules(Request $request, WebshopCheckoutContext $context): array
    {
        $cart = $context->items;

        return [
            PickupSelection::FIELD_DATE => [
                'required', 'date_format:Y-m-d',
                function (string $attribute, mixed $value, \Closure $fail) use ($request, $cart) {
                    $location = PickupLocation::active()->whereKey((int) $request->input(PickupSelection::FIELD_LOCATION))->first();
                    // érvénytelen helynél a hely hibája szól, itt nincs mit ellenőrizni
                    if (!$location || !is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                        return;
                    }
                    $state = (new PickupCalendar())->dayState($location, Carbon::createFromFormat('Y-m-d', $value), $cart);
                    if ($state !== PickupCalendar::STATE_AVAILABLE) {
                        $fail(__($state === PickupCalendar::STATE_FULL ? 'webshop-pickup::pickup.day.became_full' : 'webshop-pickup::pickup.day.not_available'));
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            PickupSelection::FIELD_DATE . '.required' => __('webshop-pickup::pickup.day.required'),
            PickupSelection::FIELD_DATE . '.date_format' => __('webshop-pickup::pickup.day.required'),
        ];
    }
}

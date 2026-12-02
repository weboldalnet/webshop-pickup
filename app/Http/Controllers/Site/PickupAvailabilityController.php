<?php

namespace Weboldalnet\WebshopPickup\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopCartService;
use Weboldalnet\WebshopPickup\Models\PickupLocation;
use Weboldalnet\WebshopPickup\Services\PickupCalendar;
use Weboldalnet\WebshopPickup\Support\PickupSelection;

/**
 * A pénztár naptárának és idősávjainak adata (JSON, 2026-11-27) a vásárló kosarához: a napok állapota egy hónapra,
 * a legkorábbi nap magyarázata, a betelt napok, és egy nap idősávjai.
 */
class PickupAvailabilityController extends Controller
{
    public function calendar(Request $request): JsonResponse
    {
        $location = PickupLocation::active()->whereKey((int) $request->query('location'))->first();
        if (!$location) {
            return response()->json(['message' => __('webshop-pickup::pickup.location.invalid')], 404);
        }
        // a választott hely a következő megnyitáskor is előválasztva
        session([PickupSelection::SESSION_LOCATION => $location->id]);

        $cart = WebshopCartService::getContent();
        $calendar = new PickupCalendar();
        $lead = $calendar->cartLeadDays($cart);
        $earliest = $calendar->earliestDate($lead['days'], $location->id);
        $last = $calendar->lastSelectableDate();

        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))
            ? Carbon::createFromFormat('Y-m-d', $request->query('month') . '-01')->startOfDay()
            : $earliest->copy()->startOfMonth();
        // a hónap a ma és az utolsó választható nap közé szorítva
        $minMonth = $calendar->now()->startOfMonth();
        $maxMonth = $last->copy()->startOfMonth();
        if ($month->lt($minMonth)) {
            $month = $minMonth;
        }
        if ($month->gt($maxMonth)) {
            $month = $maxMonth;
        }

        $days = $calendar->month($location, (int) $month->year, (int) $month->month, $cart);
        $fullDates = array_values(array_map(
            fn ($day) => Carbon::createFromFormat('Y-m-d', $day['date']),
            array_filter($days, fn ($day) => $day['state'] === PickupCalendar::STATE_FULL)
        ));

        $earliestLabel = PickupSelection::shortDateLabel($earliest);

        return response()->json([
            'month' => $month->format('Y-m'),
            'title' => $this->monthTitle($month),
            'offset' => (int) $month->dayOfWeekIso - 1,
            'prev' => $month->gt($minMonth) ? $month->copy()->subMonth()->format('Y-m') : null,
            'next' => $month->lt($maxMonth) ? $month->copy()->addMonth()->format('Y-m') : null,
            'days' => $days,
            'earliest' => $earliest->format('Y-m-d'),
            'earliest_text' => $lead['product']
                ? __('webshop-pickup::pickup.day.earliest', ['product' => $lead['product'], 'days' => $lead['days'], 'date' => $earliestLabel])
                : __('webshop-pickup::pickup.day.earliest_plain', ['date' => $earliestLabel]),
            'full_text' => $fullDates ? __('webshop-pickup::pickup.day.full_days', ['dates' => $this->dateList($fullDates)]) : null,
            'location' => ['id' => $location->id, 'name' => $location->name],
        ]);
    }

    public function slots(Request $request): JsonResponse
    {
        $location = PickupLocation::active()->whereKey((int) $request->query('location'))->first();
        $date = (string) $request->query('date');
        if (!$location || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return response()->json(['slots' => [], 'selected_text' => null]);
        }

        $day = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        $calendar = new PickupCalendar();
        $available = $calendar->dayState($location, $day, WebshopCartService::getContent()) === PickupCalendar::STATE_AVAILABLE;

        return response()->json([
            'slots' => $available ? $calendar->slots($location, $day) : [],
            'selected_text' => __('webshop-pickup::pickup.day.selected', ['date' => PickupSelection::shortDateLabel($day)]),
            // magyarul a névelő a név kezdőhangja szerint („A Diósgyőri …”, „Az Ady …”); a többi nyelv nem használja
            'subtitle' => __('webshop-pickup::pickup.slot.subtitle', ['location' => $location->name, 'article' => preg_match('~^[aáeéiíoóöőuúüű]~iu', (string) $location->name) ? 'az' : 'a']),
            'date_label' => PickupSelection::shortDateLabel($day),
        ]);
    }

    private function monthTitle(Carbon $month): string
    {
        $locale = app()->getLocale();

        return $locale === 'hu' ? $month->copy()->locale('hu')->translatedFormat('Y. F') : $month->copy()->locale($locale)->translatedFormat('F Y');
    }

    /** „november 25., 28. és 29.” / „25, 28 and 29 November” */
    private function dateList(array $dates): string
    {
        $locale = app()->getLocale();
        if ($locale === 'hu') {
            $parts = [];
            foreach ($dates as $i => $date) {
                $parts[] = $i === 0 ? $date->copy()->locale('hu')->translatedFormat('F j.') : $date->format('j.');
            }
            $last = array_pop($parts);

            return ucfirst($parts ? implode(', ', $parts) . ' és ' . $last : $last);
        }

        $parts = array_map(fn ($date) => $date->format('j'), $dates);
        $last = array_pop($parts);
        $month = end($dates)->copy()->locale($locale)->translatedFormat('F');

        return ($parts ? implode(', ', $parts) . ' and ' . $last : $last) . ' ' . $month;
    }
}

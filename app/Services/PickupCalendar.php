<?php

namespace Weboldalnet\WebshopPickup\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Weboldalnet\WebshopAiDefault\Models\WebshopCategory;
use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;
use Weboldalnet\WebshopPickup\Models\PickupDay;
use Weboldalnet\WebshopPickup\Models\PickupItemSetting;
use Weboldalnet\WebshopPickup\Models\PickupLocation;
use Weboldalnet\WebshopPickup\Models\PickupReservation;
use Weboldalnet\WebshopPickup\Support\HungarianHolidays;
use Weboldalnet\WebshopPickup\Support\PickupSettings;

/**
 * AZ ÁTVÉTELI NAPTÁR SZÁMÍTÁSA (2026-11-27).
 *
 * - Elkészítési idő: a kosár termékei közül a leghosszabb, munkanapban (hétfő–péntek, ünnepnap nélkül; a naptár
 *   kivételei felülírják). Termék → kategória (és szülői) → beállítás alapértéke; az alapérték egyben a minimum.
 * - Legkorábbi nap: ma (a napi határidő után holnap) + az elkészítési idő munkanapban. Az átvétel maga hétvégén is
 *   lehet, ha az üzlet nyitva van.
 * - Napállapot: unavailable (nem rendelhető: túl korai vagy túl késői), closed (zárva), full (betelt: a kosár
 *   egységei már nem férnek el a napi kapacitásban), available.
 * - Idősáv: a hely sávjai a nyitvatartáson belül; betelt, ha a sávonkénti rendelésszám elérte a korlátot.
 */
class PickupCalendar
{
    public const STATE_UNAVAILABLE = 'unavailable';
    public const STATE_CLOSED = 'closed';
    public const STATE_FULL = 'full';
    public const STATE_AVAILABLE = 'available';

    private Carbon $now;

    /** @var array<string, ?PickupItemSetting> */
    private array $itemSettings = [];

    /** @var array<int, ?int> kategória => szülő */
    private array $parents = [];

    public function __construct(?Carbon $now = null)
    {
        $this->now = $now ? $now->copy() : now();
    }

    public function now(): Carbon
    {
        return $this->now->copy();
    }

    // --- Kosár: elkészítési idő és kapacitás-egység ---

    /**
     * A kosár elkészítési ideje munkanapban, és melyik termék adja (a vásárlónak kiírt magyarázathoz).
     *
     * @return array{days: int, product: ?string}
     */
    public function cartLeadDays(array $cart): array
    {
        $days = PickupSettings::defaultLeadDays();
        $product = null;
        foreach ($cart as $line) {
            $lead = $this->productLeadDays((int) ($line['product_id'] ?? 0), $line['category_id'] ?? null);
            if ($lead > $days || $product === null) {
                $days = $lead;
                $product = (string) ($line['name'] ?? '');
            }
        }

        return ['days' => $days, 'product' => $product];
    }

    /** A kosár kapacitás-egysége (darab × termékenkénti egység). */
    public function cartUnits(array $cart): float
    {
        $units = 0.0;
        foreach ($cart as $line) {
            $units += max(0, (int) ($line['quantity'] ?? 0)) * $this->productUnits((int) ($line['product_id'] ?? 0), $line['category_id'] ?? null);
        }

        return round($units, 2);
    }

    public function productLeadDays(int $productId, ?int $categoryId = null): int
    {
        $value = $this->itemValue($productId, $categoryId, 'lead_days');

        return max(PickupSettings::defaultLeadDays(), $value === null ? 0 : (int) $value);
    }

    public function productUnits(int $productId, ?int $categoryId = null): float
    {
        $value = $this->itemValue($productId, $categoryId, 'capacity_units');

        return $value === null ? PickupSettings::defaultUnits() : max(0.0, (float) $value);
    }

    /** A termék, majd a kategóriája és annak szülői beállítása (az első kitöltött érték). */
    private function itemValue(int $productId, ?int $categoryId, string $field): mixed
    {
        $value = $this->itemSetting(PickupItemSetting::SCOPE_PRODUCT, $productId)?->{$field};
        if ($value !== null) {
            return $value;
        }

        $categoryId ??= $productId ? WebshopProduct::withTrashed()->whereKey($productId)->value('category_id') : null;
        $guard = 0;
        while ($categoryId && $guard++ < 20) {
            $value = $this->itemSetting(PickupItemSetting::SCOPE_CATEGORY, (int) $categoryId)?->{$field};
            if ($value !== null) {
                return $value;
            }
            $categoryId = $this->parentOf((int) $categoryId);
        }

        return null;
    }

    private function itemSetting(string $scope, int $id): ?PickupItemSetting
    {
        $key = $scope . ':' . $id;
        if (!array_key_exists($key, $this->itemSettings)) {
            $this->itemSettings[$key] = $id ? PickupItemSetting::where('scope', $scope)->where('scope_id', $id)->first() : null;
        }

        return $this->itemSettings[$key];
    }

    private function parentOf(int $categoryId): ?int
    {
        if (!array_key_exists($categoryId, $this->parents)) {
            $this->parents[$categoryId] = WebshopCategory::withTrashed()->whereKey($categoryId)->value('parent_id');
        }

        return $this->parents[$categoryId] ? (int) $this->parents[$categoryId] : null;
    }

    // --- Munkanap, legkorábbi nap ---

    /** Munkanap-e (az elkészítési idő számításához): naptár-kivétel, különben hétfő–péntek, ünnepnap nélkül. */
    public function isWorkingDay(Carbon $date, ?int $locationId = null): bool
    {
        $override = $this->overrideFor($date, $locationId, 'is_working_day');
        if ($override !== null) {
            return (bool) $override;
        }

        return $date->isWeekday() && !HungarianHolidays::isHoliday($date);
    }

    /** A legkorábbi átvételi nap ennyi munkanapos elkészítési időnél. */
    public function earliestDate(int $leadDays, ?int $locationId = null): Carbon
    {
        $date = $this->now->copy()->startOfDay();
        $cutoff = PickupSettings::cutoffTime();
        if ($cutoff !== null && $this->now->format('H:i') >= $cutoff) {
            $date->addDay();
        }

        $counted = 0;
        $guard = 0;
        while ($counted < $leadDays && $guard++ < 400) {
            $date->addDay();
            if ($this->isWorkingDay($date, $locationId)) {
                $counted++;
            }
        }

        return $date;
    }

    public function lastSelectableDate(): Carbon
    {
        return $this->now->copy()->startOfDay()->addDays(PickupSettings::horizonDays());
    }

    // --- Napok és idősávok ---

    /**
     * Egy hónap napjai egy helyen, a kosárhoz.
     *
     * @return array<int, array{date: string, day: int, state: string, today: bool}>
     */
    public function month(PickupLocation $location, int $year, int $month, array $cart): array
    {
        $first = Carbon::create($year, $month, 1)->startOfDay();
        $last = $first->copy()->endOfMonth()->startOfDay();
        $context = $this->dayContext($location, $first, $last, $cart);

        $days = [];
        for ($date = $first->copy(); $date->lte($last); $date->addDay()) {
            $days[] = [
                'date' => $date->format('Y-m-d'),
                'day' => (int) $date->day,
                'state' => $this->stateWith($location, $date, $context),
                'today' => $date->isSameDay($this->now),
            ];
        }

        return $days;
    }

    public function dayState(PickupLocation $location, Carbon $date, array $cart): string
    {
        $date = $date->copy()->startOfDay();

        return $this->stateWith($location, $date, $this->dayContext($location, $date, $date, $cart));
    }

    /**
     * Egy nap idősávjai állapottal.
     *
     * @return array<int, array{value: string, label: string, state: string}>
     */
    public function slots(PickupLocation $location, Carbon $date): array
    {
        $date = $date->copy()->startOfDay();
        // sávonkénti foglalás csak akkor kell, ha a helynek van sávonkénti korlátja
        $taken = $location->slot_capacity === null ? collect() : PickupReservation::active()
            ->where('location_id', $location->id)
            ->whereDate('pickup_date', $date->format('Y-m-d'))
            ->selectRaw('slot, count(*) as cnt')
            ->groupBy('slot')
            ->pluck('cnt', 'slot');

        $result = [];
        foreach ($location->slotsFor((int) $date->dayOfWeekIso) as $slot) {
            $full = $location->slot_capacity !== null && (int) ($taken[$slot['value']] ?? 0) >= $location->slot_capacity;
            // a mai napon az elkezdődött idősáv már nem választható
            $past = $date->isSameDay($this->now) && $slot['from'] <= $this->now->format('H:i');
            $result[] = [
                'value' => $slot['value'],
                'label' => $slot['label'],
                'state' => $past ? self::STATE_UNAVAILABLE : ($full ? self::STATE_FULL : self::STATE_AVAILABLE),
            ];
        }

        return $result;
    }

    public function isSlotAvailable(PickupLocation $location, Carbon $date, string $slot): bool
    {
        foreach ($this->slots($location, $date) as $candidate) {
            if ($candidate['value'] === $slot) {
                return $candidate['state'] === self::STATE_AVAILABLE;
            }
        }

        return false;
    }

    /** Napi kapacitás: naptár-kivétel → hely → beállítás. */
    public function capacityFor(PickupLocation $location, Carbon $date): int
    {
        $override = $this->overrideFor($date, $location->id, 'capacity');

        return (int) ($override ?? $location->daily_capacity ?? PickupSettings::defaultCapacity());
    }

    /** A napon lefoglalt egységek (az aktív foglalásokból). */
    public function usedUnits(PickupLocation $location, Carbon $date): float
    {
        return (float) PickupReservation::active()
            ->where('location_id', $location->id)
            ->whereDate('pickup_date', $date->format('Y-m-d'))
            ->sum('units');
    }

    /**
     * Az időszak foglalt egységei naponként (admin naptár, statisztika).
     *
     * @return array<string, float>
     */
    public function usedUnitsBetween(PickupLocation $location, Carbon $from, Carbon $to): array
    {
        return PickupReservation::active()
            ->where('location_id', $location->id)
            ->whereBetween('pickup_date', [$from->format('Y-m-d'), $to->format('Y-m-d')])
            ->selectRaw("to_char(pickup_date, 'YYYY-MM-DD') as day, sum(units) as used")
            ->groupBy('day')
            ->pluck('used', 'day')
            ->map(fn ($v) => (float) $v)
            ->all();
    }

    /** @return array{earliest: Carbon, last: Carbon, units: float, used: array<string, float>, overrides: Collection} */
    private function dayContext(PickupLocation $location, Carbon $from, Carbon $to, array $cart): array
    {
        $lead = $this->cartLeadDays($cart);
        $this->preloadOverrides($from, $to);

        return [
            'earliest' => $this->earliestDate($lead['days'], $location->id),
            'last' => $this->lastSelectableDate(),
            'units' => $this->cartUnits($cart),
            'used' => $this->usedUnitsBetween($location, $from, $to),
        ];
    }

    private function stateWith(PickupLocation $location, Carbon $date, array $context): string
    {
        if ($date->lt($context['earliest']) || $date->gt($context['last'])) {
            return self::STATE_UNAVAILABLE;
        }
        if (!$location->hoursFor((int) $date->dayOfWeekIso) || $this->overrideFor($date, $location->id, 'is_closed')) {
            return self::STATE_CLOSED;
        }

        $capacity = $this->capacityFor($location, $date);
        $used = $context['used'][$date->format('Y-m-d')] ?? 0.0;
        if ($context['units'] > 0 && $used + $context['units'] > $capacity + 0.0001) {
            return self::STATE_FULL;
        }

        $slots = $this->slots($location, $date);
        if ($slots && !collect($slots)->contains('state', self::STATE_AVAILABLE)) {
            return self::STATE_FULL;
        }
        if (!$slots) {
            return self::STATE_CLOSED;
        }

        return self::STATE_AVAILABLE;
    }

    /** @var array<string, Collection> */
    private array $overrideCache = [];

    /** Az időszak naptár-kivételei egy lekérdezéssel (a havi nézet ne kérdezzen naponként). */
    private function preloadOverrides(Carbon $from, Carbon $to): void
    {
        $rows = PickupDay::whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])->get()->groupBy(fn ($row) => $row->date->format('Y-m-d'));
        for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
            $key = $date->format('Y-m-d');
            $this->overrideCache[$key] ??= $rows->get($key, collect());
        }
    }

    /** Egy naptár-kivétel mezője a napra: a helyé, különben a mindenhol érvényesé; null, ha nincs. */
    private function overrideFor(Carbon $date, ?int $locationId, string $field): mixed
    {
        $key = $date->format('Y-m-d');
        $rows = $this->overrideCache[$key] ??= PickupDay::whereDate('date', $key)->get();

        $specific = $locationId ? $rows->firstWhere('location_id', $locationId) : null;
        if ($specific && $specific->{$field} !== null && ($field !== 'is_closed' || $specific->is_closed)) {
            return $specific->{$field};
        }
        $global = $rows->firstWhere('location_id', null);
        if ($global && $global->{$field} !== null && ($field !== 'is_closed' || $global->is_closed)) {
            return $global->{$field};
        }

        return null;
    }
}

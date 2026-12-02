<?php

namespace Weboldalnet\WebshopPickup\Support;

use Illuminate\Support\Carbon;
use Weboldalnet\WebshopPickup\Models\PickupLocation;

/**
 * A pénztárban választott átvétel (hely, nap, idősáv) a beküldött adatból, és a vásárlónak kiírt formája.
 */
final class PickupSelection
{
    public const FIELD_LOCATION = 'pickup_location_id';
    public const FIELD_DATE = 'pickup_date';
    public const FIELD_SLOT = 'pickup_slot';

    /** Munkamenet-kulcs: a landolóról (?atvetel=…) vagy korábbi választásból előválasztott hely. */
    public const SESSION_LOCATION = 'ws_pickup_location';

    public function __construct(
        public readonly PickupLocation $location,
        public readonly Carbon $date,
        public readonly string $slot,
    ) {
    }

    /** A beküldött pénztár-adatból; null, ha hiányos vagy érvénytelen. */
    public static function fromData(array $data): ?self
    {
        $locationId = (int) ($data[self::FIELD_LOCATION] ?? 0);
        $date = (string) ($data[self::FIELD_DATE] ?? '');
        $slot = (string) ($data[self::FIELD_SLOT] ?? '');
        if (!$locationId || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $slot === '') {
            return null;
        }

        $location = PickupLocation::active()->whereKey($locationId)->first();

        return $location ? new self($location, Carbon::createFromFormat('Y-m-d', $date)->startOfDay(), $slot) : null;
    }

    /** „Diósgyőri cukrászda · 2026. november 23., hétfő · 11:00–13:00” */
    public function label(): string
    {
        return implode(' · ', array_filter([
            $this->location->name,
            self::dateLabel($this->date),
            PickupLocation::slotLabel($this->slot),
        ]));
    }

    /** „2026. november 23., hétfő” (az aktuális nyelven). */
    public static function dateLabel(Carbon $date): string
    {
        $locale = app()->getLocale();
        $local = $date->copy()->locale($locale);

        return $locale === 'hu' ? $local->translatedFormat('Y. F j., l') : $local->translatedFormat('l, j F Y');
    }

    /** Rövid: „november 23., hétfő”. */
    public static function shortDateLabel(Carbon $date): string
    {
        $locale = app()->getLocale();
        $local = $date->copy()->locale($locale);

        return $locale === 'hu' ? $local->translatedFormat('F j., l') : $local->translatedFormat('l, j F');
    }
}

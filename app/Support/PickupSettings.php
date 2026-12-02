<?php

namespace Weboldalnet\WebshopPickup\Support;

use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopSettingsService;

/**
 * A modul beállításai a webshop beállítás-tárában (Webshop › Átvétel beállításai).
 */
final class PickupSettings
{
    public const ENABLED = 'pickup_enabled';
    public const DEFAULT_LEAD_DAYS = 'pickup_default_lead_days';
    public const DEFAULT_CAPACITY = 'pickup_default_capacity';
    public const DEFAULT_UNITS = 'pickup_default_capacity_units';
    public const CUTOFF_TIME = 'pickup_cutoff_time';
    public const HORIZON_DAYS = 'pickup_horizon_days';
    public const CHANGE_DEADLINE_DAYS = 'pickup_change_deadline_days';

    /** Be van-e kapcsolva az átvételi időpontos pénztár. */
    public static function enabled(): bool
    {
        try {
            return WebshopSettingsService::getBool(self::ENABLED);
        } catch (\Throwable) {
            // telepítés közben (még nincs beállítás-tábla) kikapcsoltnak számít
            return false;
        }
    }

    /** Az elkészítési idő alapértéke munkanapban — egyben a minimum is (a Kisgergelynél 2). */
    public static function defaultLeadDays(): int
    {
        return max(0, (int) WebshopSettingsService::get(self::DEFAULT_LEAD_DAYS, 2));
    }

    /** Napi kapacitás egységben, ha az átvételi hely nem ad meg sajátot. */
    public static function defaultCapacity(): int
    {
        return max(0, (int) WebshopSettingsService::get(self::DEFAULT_CAPACITY, 10));
    }

    /** Kapacitás-egység darabonként, ha a termék és a kategória nem ad meg mást. */
    public static function defaultUnits(): float
    {
        return max(0.0, (float) WebshopSettingsService::get(self::DEFAULT_UNITS, 1));
    }

    /** Napi rendelési határidő (ÓÓ:PP): utána a következő naptól számol; üres = nincs. */
    public static function cutoffTime(): ?string
    {
        $value = trim((string) WebshopSettingsService::get(self::CUTOFF_TIME, ''));

        return preg_match('/^\d{2}:\d{2}$/', $value) ? $value : null;
    }

    /** Legfeljebb ennyi nappal előre választható átvételi nap. */
    public static function horizonDays(): int
    {
        return max(7, (int) WebshopSettingsService::get(self::HORIZON_DAYS, 60));
    }

    /** Az átvétel módosítása legkésőbb ennyi munkanappal előtte (a vásárlónak kiírt szöveghez). */
    public static function changeDeadlineDays(): int
    {
        return max(0, (int) WebshopSettingsService::get(self::CHANGE_DEADLINE_DAYS, 2));
    }
}

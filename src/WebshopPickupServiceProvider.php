<?php

namespace Weboldalnet\WebshopPickup;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Weboldalnet\WebshopAiDefault\Checkout\WebshopCheckoutSections;
use Weboldalnet\WebshopAiDefault\Events\WebshopOrderStatusChanged;
use Weboldalnet\WebshopAiDefault\Extensions\WebshopAdminMenu;
use Weboldalnet\WebshopAiDefault\Extensions\WebshopRules;
use Weboldalnet\WebshopAiDefault\Statistics\WebshopStatistics;
use Weboldalnet\WebshopPickup\Checkout\PickupDaySection;
use Weboldalnet\WebshopPickup\Checkout\PickupLocationSection;
use Weboldalnet\WebshopPickup\Checkout\PickupSlotSection;
use Weboldalnet\WebshopPickup\Listeners\SyncPickupReservation;
use Weboldalnet\WebshopPickup\Rules\PickupRule;
use Weboldalnet\WebshopPickup\Statistics\PickupCapacityStatistic;
use Weboldalnet\WebshopPickup\Statistics\PickupLocationStatistic;
use Weboldalnet\WebshopPickup\Statistics\PickupSlotStatistic;
use Weboldalnet\WebshopPickup\Support\PickupSettings;

/**
 * webshop-pickup — átvételi időpontos rendelés (2026-11-27). Kizárólag a webshop-ai-default bővítési pontjaira épül:
 * pénztár-szakaszok, szabály (rendelés-extra + zárolt foglalás), esemény, statisztika, admin menü.
 *
 * Bekapcsolva (Webshop › Átvétel beállításai) a pénztárban a szállítási mód és a szállítási cím helyett „Hol veszed
 * át?”, „Melyik napon?” és „Melyik idősávban?” szakasz jelenik meg, számozott lépésjelzővel. Kikapcsolva a pénztár a
 * megszokott; az admin oldalak (helyek, naptár, beállítások) ilyenkor is elérhetők az előkészítéshez.
 */
class WebshopPickupServiceProvider extends ServiceProvider
{
    public const PREFIX = 'webshop-pickup';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/webshop-pickup.php', 'webshop-pickup');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', self::PREFIX);
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', self::PREFIX);

        $this->publishes([__DIR__ . '/../config/webshop-pickup.php' => config_path('webshop-pickup.php')], self::PREFIX . '-config');
        $this->publishes([__DIR__ . '/../resources/views' => resource_path('views/vendor/' . self::PREFIX)], self::PREFIX . '-views');

        $this->registerAdminMenu();

        // ?atvetel=<rövid név> a landolóról: a hely a munkamenetben, a pénztárban előválasztva. A HTTP-kernelen át,
        // mert a kernel kéréskor a saját csoportjaival felülírja a router csoportjait (a router->pushMiddlewareToGroup elveszne).
        $kernel = $this->app->make(\Illuminate\Contracts\Http\Kernel::class);
        if (method_exists($kernel, 'appendMiddlewareToGroup')) {
            $kernel->appendMiddlewareToGroup('web', \Weboldalnet\WebshopPickup\Http\Middleware\RememberPickupLocation::class);
        }

        // a foglalás követi a rendelés állapotát (kikapcsolt modulnál is: a már meglévő foglalások miatt)
        Event::listen(WebshopOrderStatusChanged::class, SyncPickupReservation::class);

        if (PickupSettings::enabled()) {
            self::enable();
        }
    }

    /** A pénztár átvételi szakaszai, a szabály és a mutatók (a bekapcsolt modulnál; teszteknek is). */
    public static function enable(): void
    {
        WebshopCheckoutSections::remove('shipping');
        WebshopCheckoutSections::remove('shipping_address');
        WebshopCheckoutSections::register(PickupLocationSection::class);
        WebshopCheckoutSections::register(PickupDaySection::class);
        WebshopCheckoutSections::register(PickupSlotSection::class);
        if (config('webshop-pickup.steps', true)) {
            WebshopCheckoutSections::showSteps();
        }

        WebshopRules::register(PickupRule::class);

        WebshopStatistics::register(PickupLocationStatistic::class);
        WebshopStatistics::register(PickupSlotStatistic::class);
        WebshopStatistics::register(PickupCapacityStatistic::class);

        // termékoldal: előrendelési idő és legkorábbi átvétel a vásárlás dobozban; jelvény a kártyán és az oldalon
        \Weboldalnet\WebshopAiDefault\Catalog\WebshopProductPage::slot('buy.after_price', self::PREFIX . '::product.earliest', 50);
        \Weboldalnet\WebshopAiDefault\Catalog\WebshopBadges::register(function ($product, string $context) {
            $days = (new \Weboldalnet\WebshopPickup\Services\PickupCalendar())->productLeadDays((int) $product->id, $product->category_id);

            return [[
                'label' => __(self::PREFIX . '::pickup.product.badge', ['days' => $days]),
                'short' => __(self::PREFIX . '::pickup.product.badge_short', ['days' => $days]),
                'icon' => 'fa-regular fa-calendar',
                'tone' => 'light',
            ]];
        });
        // kategóriaoldal: előrendelés-szűrő (2 / 3 / 4+ munkanap)
        \Weboldalnet\WebshopAiDefault\Catalog\WebshopCatalog::filter(\Weboldalnet\WebshopPickup\Catalog\LeadTimeFilter::class);
    }

    private function registerAdminMenu(): void
    {
        $enabled = fn () => PickupSettings::enabled();

        WebshopAdminMenu::add('Gyártási lista', fn () => route('admin.webshop.pickup.production.index'), 60, $enabled);
        WebshopAdminMenu::add('Átvételi naptár', fn () => route('admin.webshop.pickup.calendar.index'), 61, $enabled);
        WebshopAdminMenu::add('Átvételi helyek', fn () => route('admin.webshop.pickup.locations.index'), 62);
        WebshopAdminMenu::add('Átvétel beállításai', fn () => route('admin.webshop.pickup.settings.index'), 63);
    }
}

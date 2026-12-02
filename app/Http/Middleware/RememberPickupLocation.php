<?php

namespace Weboldalnet\WebshopPickup\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Weboldalnet\WebshopPickup\Models\PickupLocation;
use Weboldalnet\WebshopPickup\Support\PickupSelection;

/**
 * A landoló „Rendelés átvétellel itt” gombja (?atvetel=<rövid név>) a webshop bármely oldalára vihet: a hely a
 * munkamenetben megmarad, és a pénztárban előre ki van választva. Csak akkor kérdez adatbázist, ha a paraméter ott van.
 */
class RememberPickupLocation
{
    public const PARAMETER = 'atvetel';

    public function handle(Request $request, Closure $next)
    {
        $slug = $request->query(self::PARAMETER);
        if (is_string($slug) && $slug !== '' && strlen($slug) <= 100 && $request->hasSession()) {
            $id = PickupLocation::active()->where('slug', $slug)->value('id');
            if ($id) {
                $request->session()->put(PickupSelection::SESSION_LOCATION, (int) $id);
            }
        }

        return $next($request);
    }
}

# weboldalnet/webshop-pickup

Átvételi időpontos rendelés a `weboldalnet/webshop-ai-default` csomaghoz: a vevő a pénztárban **átvételi helyet,
napot és idősávot** választ, a napi kapacitást zárolt foglalás védi. Első ügyfél: Kisgergely Cukrászda (két üzlet,
torta előrendelés). Bármely időpontos átvételre jó: pékség, virágbolt, étterem.

A modul **kizárólag a webshop-csomag bővítési pontjaira** épül (pénztár-szakaszok, szabály, esemény, statisztika,
admin menü), a csomagot nem módosítja. Ehhez a webshop-ai-default 2026-11-27-i bővítési pontjai kellenek (1.2-es sor).

## Telepítés

```bash
composer require weboldalnet/webshop-pickup
php artisan migrate --path=vendor/weboldalnet/webshop-pickup/database/migrations
```

Utána az adminban: **Webshop › Átvételi helyek** (legalább egy hely), majd **Webshop › Átvétel beállításai** ›
Bekapcsolva. A „Fizetés átvételkor” lehetőséghez a webshop Pénztár beállításaiban a személyes átvétel és a helyszíni
fizetés is legyen bekapcsolva.

## Mit csinál bekapcsolva

- **Pénztár:** a szállítási mód és a szállítási cím helyett három lépés — *Hol veszed át?* (kártyák), *Melyik napon?*
  (naptár: nem rendelhető / választható / betelt / ma, magyarázó dobozokkal), *Melyik idősávban?* — és számozott
  lépésjelző. A szállítási mód a háttérben személyes átvétel (díjmentes, „fizetés átvételkor” választható).
- **Előválasztás:** `?atvetel=<rövid név>` a landolóról (pl. `/webshop/checkout?atvetel=diosgyor`), vagy a vevő
  korábbi választása.
- **Legkorábbi nap:** ma + a kosár leghosszabb elkészítési ideje munkanapban (hétfő–péntek, magyar munkaszüneti
  napok nélkül; az admin naptárban áthelyezett munkanap és szünnap adható meg). Napi határidő után a következő naptól.
- **Kapacitás:** termékenként / kategóriánként megadott egység (torta 1, pogácsa 0) × darab; a nap betelt, ha a kosár
  már nem fér el. Idősávonként is korlátozható a rendelésszám.
- **Foglalás:** a rendelés tranzakciójában, a hely zárolásával — két egyszerre leadott rendelés sem foglalja túl a
  napot. Lemondáskor és sikertelen fizetéskor felszabadul, visszaállított rendelésnél újra él.
- **Rendelésen:** „Átvétel: <hely> · <nap> · <idősáv>” a visszaigazoló oldalon, a levelekben, a fiókban és az
  adminban; az admin-értesítőben és az admin rendelésnézetben a nap telítettsége is (csak adminnak).
- **Admin:** Gyártási lista (napra és helyre, idősávonként, a tételekkel és a feliratokkal, termékenkénti
  összesítővel, nyomtatható; innen módosítható egy rendelés átvétele), Átvételi naptár (telítettség, zárt napok,
  kapacitás-felülírás), Átvételi helyek, Átvétel beállításai, Előrendelési idők.
- **Statisztika** (Webshop › Statisztika): átvétel helyenként, idősávok népszerűsége, napi kapacitás kihasználtsága.

## Testreszabás a projektben

- **Kinézet:** a szakaszok nézetei `webshop-pickup::checkout.location|day|slot` (publikálás:
  `php artisan vendor:publish --tag=webshop-pickup-views`), az osztályok `.ws-pickup-*`.
- **Szakaszok helye:** `WebshopCheckoutSections::move('pickup_day', 5, 'left')` stb. a projekt
  `WebshopServiceProvider`-éből (a modul a szakaszait a saját szolgáltatójában jegyzi be).
- **Szövegek:** `lang/vendor/webshop-pickup/hu/pickup.php`.
- **Munkaszüneti napok más országra:** `config('webshop-pickup.holidays')` = meghívható osztály neve.

## Adatok

| Tábla | Mi |
|---|---|
| `webshop_pickup_locations` | hely: név, rövid név, cím, telefon, nyitvatartás naponta, idősávok, napi és idősávonkénti kapacitás |
| `webshop_pickup_days` | naptár-kivétel egy napra (egy helyre vagy mindegyikre): zárva, munkanap / szünnap, kapacitás |
| `webshop_pickup_item_settings` | előrendelési idő és kapacitás-egység termékre vagy kategóriára |
| `webshop_pickup_reservations` | foglalás rendelésenként: hely, nap, idősáv, egység, állapot |

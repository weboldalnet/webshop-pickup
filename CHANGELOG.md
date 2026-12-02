## [0.1.0] - 2026-12-02
### Első kiadás (első ügyfél: Kisgergely Cukrászda)
Migrációt IGÉNYEL (`2026_11_27_PICKUP_create_pickup_tables`). A webshop-ai-default bővítési pontjaira épül
(pénztár-szakaszok, szabály, esemény, statisztika, admin menü).
- Átvételi helyek nyitvatartással, idősávokkal, napi és idősávonkénti kapacitással; naptár-kivételek (zárva,
  áthelyezett munkanap / szünnap, kapacitás-felülírás); előrendelési idő és kapacitás-egység termékre és kategóriára.
- Pénztár: „Hol veszed át?”, „Melyik napon?”, „Melyik idősávban?” szakasz, lépésjelző, `?atvetel=` előválasztás.
- Legkorábbi nap munkanapban (magyar munkaszüneti napokkal, húsvét és pünkösd számítva), napi határidő.
- Foglalás a rendelés tranzakciójában, a hely zárolásával; felszabadítás lemondáskor és sikertelen fizetéskor.
- Rendelés-extra (átvétel) a levelekben és az adminban; a nap telítettsége csak az adminnak.
- Admin: gyártási lista (nyomtatható, átvétel-módosítással), átvételi naptár, helyek, beállítások, előrendelési idők.
- Statisztika: átvétel helyenként, idősávok népszerűsége, kapacitás-kihasználtság.

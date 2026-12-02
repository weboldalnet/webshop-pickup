<?php

// webshop-pickup — a vásárlói felület szövegei (2026-11-27). A projekt a lang/vendor/webshop-pickup/hu/pickup.php-val felülírhatja.
return [
    'open_hours' => 'nyitva :from–:to',

    'location' => [
        'title' => 'Hol veszed át?',
        'subtitle' => 'A rendelésed a választott helyen, a pultnál vár.',
        'required' => 'Válaszd ki, hol veszed át a rendelésed.',
        'invalid' => 'Ez az átvételi hely nem választható.',
    ],

    'day' => [
        'title' => 'Melyik napon?',
        'subtitle' => 'Csak azokat a napokat választhatod, amelyekre még van szabad kapacitás.',
        'earliest' => 'A kosaradban lévő :product :days munkanappal előre rendelhető, ezért a legkorábbi átvételi nap :date.',
        'earliest_plain' => 'A legkorábbi átvételi nap :date.',
        'full_days' => ':dates betelt: ezekre a napokra már nem vállalunk több rendelést.',
        'selected' => 'Kiválasztva: :date',
        'none_selected' => 'Válassz napot a naptárban.',
        'required' => 'Válaszd ki az átvétel napját.',
        'not_available' => 'Erre a napra már nem lehet átvételt választani. Válassz másik napot.',
        'became_full' => 'A választott nap közben betelt. Válassz másik napot.',
        'prev' => 'Előző hónap',
        'next' => 'Következő hónap',
        'legend_selected' => 'Kiválasztott',
        'legend_available' => 'Választható',
        'legend_full' => 'Betelt',
        'weekdays' => ['H', 'K', 'Sze', 'Cs', 'P', 'Szo', 'V'],
    ],

    'slot' => [
        'title' => 'Melyik idősávban?',
        'subtitle' => ':Article :location nyitvatartása szerint.',
        'subtitle_plain' => 'Az átvételi hely nyitvatartása szerint.',
        'pick_day_first' => 'Előbb válassz napot.',
        'none' => 'Erre a napra nincs választható idősáv.',
        'required' => 'Válaszd ki az átvétel idősávját.',
        'not_available' => 'Ez az idősáv nem választható. Válassz másikat.',
        'full' => 'betelt',
    ],

    'summary' => [
        'title' => 'Átvétel',
    ],

    'extra' => [
        'label' => 'Átvétel',
        'capacity_label' => 'Napi kapacitás',
        'capacity_value' => ':used / :capacity egység foglalt ezzel a rendeléssel',
        'capacity_warning' => ':used / :capacity egység foglalt ezzel a rendeléssel — a nap majdnem betelt',
    ],

    'notice' => 'Az átvétel napját legkésőbb előtte :days munkanappal módosíthatod telefonon.',

    'product' => [
        'lead' => ':days munkanappal előre rendelhető',
        'earliest' => 'Legkorábbi átvétel:',
        'badge' => ':days munkanappal előre',
        'badge_short' => ':days munkanap',
    ],

    'filter' => [
        'title' => 'Előrendelés',
        'all' => 'Mind',
        'option_2' => '2 munkanappal előre',
        'option_3' => '3 munkanappal előre',
        'option_4plus' => '4 vagy több munkanappal előre',
    ],
];

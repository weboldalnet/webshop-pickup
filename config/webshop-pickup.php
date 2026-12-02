<?php

return [
    /*
     | Számozott lépésjelző a pénztár tetején, ha a modul be van kapcsolva (Hol veszed át? → … → Fizetés).
     */
    'steps' => true,

    /*
     | Munkaszüneti napok egy évre: null = a magyar törvényi lista (Support\HungarianHolidays); saját listához egy
     | meghívható osztály neve (__invoke(int $year): ['ÉÉÉÉ-HH-NN', …]) — closure nem, mert a config:cache nem viseli. Az áthelyezett munkanapok az admin naptárban adhatók meg.
     */
    'holidays' => null,
];

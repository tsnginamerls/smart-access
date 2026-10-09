<?php

/*
|--------------------------------------------------------------------------
| Service area: Province → Municipality → Barangay
|--------------------------------------------------------------------------
| The one list every address form uses (buyer/seller registration and the
| checkout delivery address): pick a municipality, then its barangays.
| Barangays per the PSGC / official municipal listings (Carrascal 14,
| Cantilan 17, Madrid 14, Carmen 8, Lanuza 13). Keys must match
| Seller::MUNICIPALITIES. Read through App\Support\Locations.
|
| `centers` are each town's coordinates (Wikipedia/GeoHack), only used to
| open the map pin picker near the right town.
*/

return [
    'province' => 'Surigao del Sur',

    'barangays' => [
        'Carrascal' => [
            'Adlay', 'Babuyan', 'Bacolod', 'Baybay (Pob.)', 'Bon-ot', 'Caglayag', 'Dahican',
            'Doyos (Pob.)', 'Embarcadero (Pob.)', 'Gamuton', 'Panikian', 'Pantukan', 'Saca (Pob.)', 'Tag-anito',
        ],
        'Cantilan' => [
            'Bugsukan', 'Buntalid', 'Cabangahan', 'Cabas-an', 'Calagdaan', 'Consuelo', 'General Island',
            'Lininti-an (Pob.)', 'Lobo', 'Magasang', 'Magosilom (Pob.)', 'Pag-antayan', 'Palasao', 'Parang',
            'San Pedro', 'Tapi', 'Tigabong',
        ],
        'Madrid' => [
            'Bagsac', 'Bayogo', 'Linibonan (Pob.)', 'Magsaysay', 'Manga', 'Panayogon', 'Patong Patong',
            'Quirino (Pob.)', 'San Antonio', 'San Juan', 'San Roque', 'San Vicente', 'Songkit', 'Union',
        ],
        'Carmen' => [
            'Antao', 'Cancavan', 'Carmen (Pob.)', 'Esperanza', 'Hinapoyan', 'Puyat', 'San Vicente', 'Santa Cruz',
        ],
        'Lanuza' => [
            'Agsam', 'Bocawe', 'Bunga', 'Gamuton', 'Habag', 'Mampi', 'Nurcia', 'Pakwan', 'Sibahay',
            'Zone I (Pob.)', 'Zone II (Pob.)', 'Zone III (Pob.)', 'Zone IV (Pob.)',
        ],
    ],

    'centers' => [
        'Carrascal' => [9.3683, 125.9494],
        'Cantilan'  => [9.3356, 125.9769],
        'Madrid'    => [9.2619, 125.9647],
        'Carmen'    => [9.2289, 126.0167],
        'Lanuza'    => [9.2322, 126.0592],
    ],

    // Where the map opens before a town is chosen (between Cantilan and Carmen).
    'default_center' => [9.30, 126.00],
];

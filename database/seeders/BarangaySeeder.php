<?php

namespace Database\Seeders;

use App\Models\Barangay;
use Illuminate\Database\Seeder;

class BarangaySeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'Carrascal' => [
                'Adlay', 'Babuyan', 'Bacolod', 'Baybay (Pob.)', 'Bon-ot',
                'Caglayag', 'Dahican', 'Doyos (Pob.)', 'Embarcadero (Pob.)',
                'Gamuton', 'Panikian', 'Pantukan', 'Saca (Pob.)', 'Tag-Anito',
            ],
            'Cantilan' => [
                'Bugsukan', 'Buntalid', 'Cabangahan', 'Cabas-an', 'Calagdaan',
                'Consuelo', 'General Island', 'Lininti-an', 'Lobo', 'Magasang',
                'Magosilom', 'Pag-antayan', 'Palasao', 'Parang', 'San Pedro',
                'Tapi', 'Tigabong',
            ],
            'Madrid' => [
                'Bagsac', 'Bayogo', 'Linibonan (Pob.)', 'Magsaysay', 'Manga',
                'Panayogon', 'Patong-Patong', 'Quirino (Pob.)', 'San Antonio',
                'San Juan', 'San Roque', 'San Vicente', 'Songkit', 'Union',
            ],
            'Carmen' => [
                'Antao', 'Cancavan', 'Carmen (Pob.)', 'Esperanza',
                'Hinapoyan', 'Puyat', 'San Vicente', 'Santa Cruz',
            ],
            'Lanuza' => [
                'Agsam', 'Bocawe', 'Bunga', 'Gamuton', 'Habag', 'Mampi',
                'Nurcia', 'Pakwan', 'Sibahay',
                'Zone I (Pob.)', 'Zone II (Pob.)', 'Zone III (Pob.)', 'Zone IV (Pob.)',
            ],
        ];

        foreach ($data as $municipality => $barangays) {
            foreach ($barangays as $name) {
                Barangay::updateOrCreate(
                    ['name' => $name, 'municipality' => $municipality],
                    ['province' => 'Surigao del Sur']
                );
            }
        }
    }
}

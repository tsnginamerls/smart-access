<?php

namespace Database\Seeders;

use App\Models\Barangay;
use App\Models\PickupPoint;
use Illuminate\Database\Seeder;

class PickupPointSeeder extends Seeder
{
    public function run(): void
    {
        $poblacion = Barangay::where('name', 'Poblacion')->first();

        $points = [
            [
                'name'           => 'Municipal Hall Pick-up Point',
                'address'        => 'Poblacion, Carcanmadcarlan, Surigao del Sur',
                'barangay_id'    => $poblacion?->id,
                'contact_person' => 'LGU Staff',
                'contact_phone'  => '09000000001',
                'schedule'       => ['Mon–Fri, 8AM–5PM'],
            ],
            [
                'name'           => 'Public Market Hub',
                'address'        => 'Public Market, Carcanmadcarlan',
                'barangay_id'    => $poblacion?->id,
                'contact_phone'  => '09000000002',
                'schedule'       => ['Mon–Sun, 6AM–6PM'],
            ],
        ];

        foreach ($points as $point) {
            PickupPoint::firstOrCreate(['name' => $point['name']], $point);
        }
    }
}

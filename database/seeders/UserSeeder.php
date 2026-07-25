<?php

namespace Database\Seeders;

use App\Models\Barangay;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $barangay = Barangay::first();

        // Admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@smartmarket.ph'],
            [
                'name'     => 'LGU Admin',
                'phone'    => '09000000001',
                'password' => Hash::make('password'),
                'role'     => 'admin',
            ]
        );

        // Demo seller
        $sellerUser = User::firstOrCreate(
            ['email' => 'seller@smartmarket.ph'],
            [
                'name'        => 'Maria Santos',
                'phone'       => '09111111111',
                'password'    => Hash::make('password'),
                'role'        => 'seller',
                'barangay_id' => $barangay?->id,
            ]
        );

        $demoSeller = Seller::firstOrCreate(
            ['user_id' => $sellerUser->id],
            [
                'business_name'   => 'Maria\'s Delicacies',
                'bio'             => 'Homemade local delicacies made with love.',
                'lgu_verified'    => true,
                'verified_by'     => $admin->id,
                'verified_at'     => now(),
                'capacity_status' => 'available',
                'latitude'        => 9.2372,
                'longitude'       => 125.9753,
                'address'         => 'Barangay Poblacion, Carrascal, Surigao del Sur',
            ]
        );

        // Backfill location if the record already existed without coordinates
        if (! $demoSeller->latitude) {
            $demoSeller->update([
                'latitude'  => 9.2372,
                'longitude' => 125.9753,
                'address'   => 'Barangay Poblacion, Carrascal, Surigao del Sur',
            ]);
        }

        // Demo buyer
        User::firstOrCreate(
            ['email' => 'buyer@smartmarket.ph'],
            [
                'name'     => 'Juan dela Cruz',
                'phone'    => '09222222222',
                'password' => Hash::make('password'),
                'role'     => 'buyer',
            ]
        );
    }
}

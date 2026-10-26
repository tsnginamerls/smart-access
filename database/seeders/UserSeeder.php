<?php

namespace Database\Seeders;

use App\Models\Seller;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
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
                'municipality'    => 'Carrascal',
                'street'          => 'Barangay Poblacion',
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

        // Demo seller: Violy
        $violyUser = User::firstOrCreate(
            ['email' => 'violy@gmail.com'],
            [
                'name'        => 'Violy Bungcaras',
                'phone'       => '09333333333',
                'password'    => Hash::make('password'),
                'role'        => 'seller',
            ]
        );
        $violySeller = Seller::firstOrCreate(
            ['user_id' => $violyUser->id],
            [
                'business_name'   => 'Violy made',
                'bio'             => 'Handcrafted local products from Adlay.',
                'lgu_verified'    => true,
                'verified_by'     => $admin->id,
                'verified_at'     => now()->subMonths(1),
                'capacity_status' => 'available',
                'latitude'        => 9.2500,
                'longitude'       => 125.9800,
                'address'         => 'Adlay, Carrascal, Surigao del Sur',
                'municipality'    => 'Carrascal',
                'barangay'        => 'Adlay',
            ]
        );
        if (! $violySeller->lgu_verified) {
            $violySeller->update(['lgu_verified' => true, 'verified_by' => $admin->id, 'verified_at' => now()->subMonths(1)]);
        }

        // Demo seller: Jovie
        $jovieUser = User::firstOrCreate(
            ['email' => 'jovie@gmail.com'],
            [
                'name'     => 'jovie',
                'phone'    => '09444444444',
                'password' => Hash::make('password'),
                'role'     => 'seller',
            ]
        );
        $jovieSeller = Seller::firstOrCreate(
            ['user_id' => $jovieUser->id],
            [
                'business_name'   => 'joviewow',
                'bio'             => 'Local native products and delicacies.',
                'lgu_verified'    => true,
                'verified_by'     => $admin->id,
                'verified_at'     => now()->subMonths(2),
                'capacity_status' => 'available',
                'latitude'        => 9.2450,
                'longitude'       => 125.9700,
                'address'         => 'Carrascal, Surigao del Sur',
                'municipality'    => 'Carrascal',
            ]
        );
        if (! $jovieSeller->lgu_verified) {
            $jovieSeller->update(['lgu_verified' => true, 'verified_by' => $admin->id, 'verified_at' => now()->subMonths(2)]);
        }

        // Demo sellers start with the current Seller Terms accepted (real
        // sellers accept them at registration or on /seller/terms).
        User::where('role', 'seller')
            ->whereIn('id', [$sellerUser->id, $demoSeller->user_id, $violySeller->user_id, $jovieSeller->user_id])
            ->whereNull('terms_accepted_at')
            ->get()
            ->each(fn (User $u) => $u->forceFill(['terms_accepted_at' => now(), 'terms_version' => config('terms.version')])->save());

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

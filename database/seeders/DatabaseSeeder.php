<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Location;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
        ]);

        // Create a default location
        $location = Location::firstOrCreate([
            'code' => 'MAIN'
        ], [
            'name' => 'Main Store',
            'address' => '123 Main Street, Jakarta, Indonesia',
            'timezone' => 'Asia/Jakarta',
            'currency' => 'IDR',
            'tax_rate' => 0.1100,
            'is_active' => true,
        ]);

        // Create or update super admin user
        $superAdmin = User::firstOrCreate([
            'email' => 'admin@pos.com'
        ], [
            'name' => 'Super Admin',
            'password' => Hash::make('password'),
            'phone' => '+628123456789',
            'status' => 'active',
        ]);

        $superAdmin->assignRole('super_admin');
        $superAdmin->locations()->syncWithoutDetaching([$location->id => ['is_primary' => true]]);

        // Create or update store manager user
        $storeManager = User::firstOrCreate([
            'email' => 'manager@pos.com'
        ], [
            'name' => 'Store Manager',
            'password' => Hash::make('password'),
            'phone' => '+628123456788',
            'status' => 'active',
        ]);

        $storeManager->assignRole('store_manager');
        $storeManager->locations()->syncWithoutDetaching([$location->id => ['is_primary' => true]]);

        // Create or update cashier user
        $cashier = User::firstOrCreate([
            'email' => 'cashier@pos.com'
        ], [
            'name' => 'Cashier',
            'password' => Hash::make('password'),
            'phone' => '+628123456787',
            'status' => 'active',
        ]);

        $cashier->assignRole('cashier');
        $cashier->locations()->syncWithoutDetaching([$location->id => ['is_primary' => true]]);

        $this->command->info('Default users created:');
        $this->command->info('Super Admin: admin@pos.com / password');
        $this->command->info('Store Manager: manager@pos.com / password');
        $this->command->info('Cashier: cashier@pos.com / password');
    }
}

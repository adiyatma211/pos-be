<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing roles and permissions
        DB::table('role_has_permissions')->delete();
        DB::table('model_has_roles')->delete();
        DB::table('model_has_permissions')->delete();
        Role::query()->delete();
        Permission::query()->delete();

        // Define permissions
        $permissions = [
            // Dashboard permissions
            'dashboard.view',
            'dashboard.analytics',

            // Product permissions
            'products.view',
            'products.create',
            'products.edit',
            'products.delete',
            'products.import',
            'products.export',

            // Category permissions
            'categories.view',
            'categories.create',
            'categories.edit',
            'categories.delete',

            // Transaction permissions
            'transactions.view',
            'transactions.create',
            'transactions.edit',
            'transactions.delete',
            'transactions.refund',
            'transactions.void',

            // Receipt permissions
            'receipts.view',
            'receipts.generate',
            'receipts.upload',
            'receipts.download',
            'receipts.delete',
            'receipts.email',

            // Stock permissions
            'stock.view',
            'stock.adjust',
            'stock.transfer',
            'stock.history',
            'stock.report',

            // User permissions
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            'users.assign_roles',
            'users.assign_locations',

            // Reports permissions
            'reports.sales',
            'reports.inventory',
            'reports.financial',
            'reports.customer',
            'reports.employee',
            'reports.export',

            // System permissions
            'system.view',
            'system.edit',
            'system.backup',
            'system.maintenance',
            'system.logs',
            'system.settings',

            // Location permissions
            'locations.view',
            'locations.create',
            'locations.edit',
            'locations.delete',
            'locations.manage',
        ];

        // Create permissions
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Define roles with their permissions
        $roles = [
            'super_admin' => $permissions, // All permissions

            'regional_manager' => [
                'dashboard.view', 'dashboard.analytics',
                'products.view', 'products.create', 'products.edit', 'products.import', 'products.export',
                'categories.view', 'categories.create', 'categories.edit',
                'transactions.view', 'transactions.create', 'transactions.edit', 'transactions.refund',
                'receipts.view', 'receipts.generate', 'receipts.download', 'receipts.email',
                'stock.view', 'stock.adjust', 'stock.transfer', 'stock.history', 'stock.report',
                'users.view', 'users.create', 'users.edit', 'users.assign_roles', 'users.assign_locations',
                'reports.sales', 'reports.inventory', 'reports.financial', 'reports.customer', 'reports.employee', 'reports.export',
                'locations.view', 'locations.create', 'locations.edit', 'locations.manage',
            ],

            'store_manager' => [
                'dashboard.view', 'dashboard.analytics',
                'products.view', 'products.create', 'products.edit', 'products.import', 'products.export',
                'categories.view', 'categories.create', 'categories.edit',
                'transactions.view', 'transactions.create', 'transactions.edit', 'transactions.refund', 'transactions.void',
                'receipts.view', 'receipts.generate', 'receipts.upload', 'receipts.download', 'receipts.email',
                'stock.view', 'stock.adjust', 'stock.transfer', 'stock.history', 'stock.report',
                'users.view', 'users.create', 'users.edit', 'users.assign_locations',
                'reports.sales', 'reports.inventory', 'reports.financial', 'reports.customer', 'reports.employee', 'reports.export',
            ],

            'supervisor' => [
                'dashboard.view',
                'products.view', 'products.edit',
                'categories.view',
                'transactions.view', 'transactions.edit', 'transactions.refund',
                'receipts.view', 'receipts.generate', 'receipts.download',
                'stock.view', 'stock.adjust', 'stock.history',
                'reports.sales', 'reports.inventory', 'reports.customer',
            ],

            'cashier' => [
                'dashboard.view',
                'products.view',
                'categories.view',
                'transactions.create', 'transactions.view',
                'receipts.view', 'receipts.generate', 'receipts.download',
                'stock.view',
            ],

            'stock_keeper' => [
                'dashboard.view',
                'products.view',
                'categories.view',
                'transactions.view',
                'stock.view', 'stock.adjust', 'stock.transfer', 'stock.history', 'stock.report',
                'reports.inventory',
            ],

            'viewer' => [
                'dashboard.view',
                'products.view',
                'categories.view',
                'transactions.view',
                'receipts.view',
                'stock.view',
                'reports.sales', 'reports.inventory',
            ],
        ];

        // Create roles and assign permissions
        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate(['name' => $roleName]);
            $role->syncPermissions($rolePermissions);
        }

        $this->command->info('Roles and permissions created successfully!');
        $this->command->info('Created ' . count($permissions) . ' permissions and ' . count($roles) . ' roles.');
    }
}
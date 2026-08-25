<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed the application's roles and permissions.
     *
     * All records use the 'sanctum' guard so they apply to API requests
     * authenticated via Sanctum tokens (auth:sanctum), not the 'web' guard.
     */
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $manageProducts = Permission::firstOrCreate([
            'name' => 'manage products',
            'guard_name' => 'sanctum',
        ]);

        $admin = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'sanctum',
        ]);

        Role::firstOrCreate([
            'name' => 'customer',
            'guard_name' => 'sanctum',
        ]);

        $admin->givePermissionTo($manageProducts);

        // Create a default admin user for testing.
        // firstOrCreate keeps this safe to run multiple times.
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password123'),
            ]
        );

        $adminUser->assignRole('admin');
    }
}

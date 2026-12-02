<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Safe to run any number of times (including on production during deploys):
 * it only creates permissions and roles that are missing.
 */
class PermissionSeeder extends Seeder
{
    public const PERMISSIONS = [
        'view clients',
        'add clients',
        'edit clients',

        'view user accounts',
        'add user accounts',
        'edit user accounts',

        'view payment records',
        'add payment records',
        'edit payment records',
    ];

    public function run()
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // The Admin role always has every permission.
        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web'])
            ->givePermissionTo(Permission::all());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

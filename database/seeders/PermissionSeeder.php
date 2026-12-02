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

        'view progress reports',
        'add progress reports',
        'edit progress reports',
        'delete progress reports',

        'view payment records',
        'add payment records',
        'edit payment records',
        'delete payment records',

        'view user accounts',
        'add user accounts',
        'edit user accounts',
        'assign roles',

        'manage roles',

        // Memberships (MVP 01). Only the Admin role gets these automatically;
        // grant them to other roles from the Roles page.
        'view membership plans',
        'manage membership plans',
        'view memberships',
        'purchase memberships',
        'renew memberships',
        'cancel memberships',
        'override membership prices',
        'backdate memberships',

        // MVP 02: client notes log (assessments reuse the progress report permissions, R16)
        'view client notes',
        'add client notes',
        'manage client notes',

        // MVP 03: finance (single-entry income and expenses, R21, R24)
        'view finance summary',
        'view income',
        'add income',
        'edit income',
        'delete income',
        'view expenses',
        'add expenses',
        'edit expenses',
        'delete expenses',
        'manage finance categories',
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

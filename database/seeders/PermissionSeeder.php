<?php

namespace Database\Seeders;

use App\Models\TrainerProfile;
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
        // MVP 13: refund on cancellation (C66) and the gym performance reports (C68, R49)
        'refund memberships',
        'view reports',
        // MVP 14: client message history and sending (R52)
        'view client messages',
        'send client messages',
        // MVP 16: audit history (C83) and gym settings (R57)
        'view audit log',
        'manage settings',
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

        // MVP 04: trainers (R27). "view assigned clients" limits the client
        // list and profiles to the user's own assigned clients (C32).
        'view trainers',
        'manage trainers',
        'assign trainers',
        'view assigned clients',

        // MVP 05: training groups (R29). Trainers see the groups they lead
        // through "view assigned clients" (C35).
        'view training groups',
        'manage training groups',

        // MVP 06: exercise catalogue (C41, R31). "manage" also covers the lists.
        'view exercises',
        'manage exercises',

        // MVP 07: workout routines (C42, R33). "manage routines" covers the user's own routines;
        // "manage all routines" covers everyone's.
        'manage routines',
        'manage all routines',

        // MVP 08: training plans (C46, R36). Plans are only visible for clients and groups the
        // user can already see.
        'view training plans',
        'manage training plans',

        // MVP 09: training sessions (R39). Visibility follows the plan's client or group.
        'view training sessions',
        'manage training sessions',

        // MVP 10: workout logs (R42). Visibility follows the client.
        'view workout logs',
        'manage workout logs',
    ];

    /** Permissions the Trainer role starts with (R26, C41, R33, R36, R39, R42). Only applied when the role is first created. */
    public const TRAINER_ROLE_PERMISSIONS = [
        'view assigned clients',
        'view exercises',
        'manage routines',
        'view training plans',
        'manage training plans',
        'view training sessions',
        'manage training sessions',
        'view workout logs',
        'manage workout logs',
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

        // Created once with a starting set; afterwards it is managed on the
        // Roles page, so re-running the seeder never re-adds removed permissions.
        $trainer = Role::firstOrCreate(['name' => TrainerProfile::ROLE, 'guard_name' => 'web']);
        if ($trainer->wasRecentlyCreated) {
            $trainer->givePermissionTo(self::TRAINER_ROLE_PERMISSIONS);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

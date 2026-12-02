<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Safe on production: permissions and the admin user are only created
     * when missing. Fake users are only added in the local environment.
     *
     * @return void
     */
    public function run()
    {
        $this->call([
            PermissionSeeder::class,
            AdminUserSeeder::class,
        ]);

        if (app()->environment('local')) {
            User::factory(30)->create();
        }
    }
}

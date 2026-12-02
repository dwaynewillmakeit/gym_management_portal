<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Creates the first administrator from ADMIN_NAME / ADMIN_EMAIL / ADMIN_PASSWORD
 * (see config/seeding.php). If the user already exists it only makes sure they
 * have the Admin role: an existing password is never changed.
 */
class AdminUserSeeder extends Seeder
{
    public function run()
    {
        $config = config('seeding.admin');

        if (empty($config['email'])) {
            $this->command?->warn('ADMIN_EMAIL is not set: skipping admin user.');

            return;
        }

        $user = User::where('email', $config['email'])->first();

        if (! $user) {
            $password = $config['password'] ?: Str::random(20);

            $user = new User();
            $user->name = $config['name'] ?: 'Administrator';
            $user->email = $config['email'];
            $user->password = Hash::make($password);
            $user->email_verified_at = now();
            $user->is_active = true;
            $user->save();

            $this->command?->info("Admin user created: {$user->email}");

            if (empty($config['password'])) {
                $this->command?->warn("Generated password (shown once, change it after logging in): {$password}");
            }
        }

        if (! $user->hasRole('Admin')) {
            $user->assignRole('Admin');
        }
    }
}

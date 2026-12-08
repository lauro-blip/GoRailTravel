<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        ['email' => $email, 'password' => $password] = config('site.admin_seed');

        if (blank($email) || blank($password)) {
            $this->command?->warn('No admin created: set ADMIN_SEED_EMAIL and ADMIN_SEED_PASSWORD in .env, then run db:seed.');

            return;
        }

        AdminUser::firstOrCreate(['email' => $email], ['name' => 'Administrator', 'password' => $password]);
    }
}

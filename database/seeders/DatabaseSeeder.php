<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Membuat akun awal. GANTI PASSWORD setelah login pertama.
     * Bisa diatur lewat .env: PAT_ADMIN_USERNAME, PAT_ADMIN_PASSWORD, PAT_ADMIN_EMAIL,
     * PAT_HR_USERNAME, PAT_HR_PASSWORD, PAT_HR_EMAIL.
     */
    public function run(): void
    {
        $adminAttributes = [
            'name' => 'Administrator',
            'password' => env('PAT_ADMIN_PASSWORD', 'password'),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ];
        $adminEmail = env('PAT_ADMIN_EMAIL');
        if (is_string($adminEmail) && $adminEmail !== '') {
            $adminAttributes['email'] = $adminEmail;
        }

        User::updateOrCreate(
            ['username' => env('PAT_ADMIN_USERNAME', 'administrator')],
            $adminAttributes,
        );

        $hrAttributes = [
            'name' => 'HR',
            'password' => env('PAT_HR_PASSWORD', 'password'),
            'role' => User::ROLE_HR,
            'is_active' => true,
        ];
        $hrEmail = env('PAT_HR_EMAIL');
        if (is_string($hrEmail) && $hrEmail !== '') {
            $hrAttributes['email'] = $hrEmail;
        }

        User::updateOrCreate(
            ['username' => env('PAT_HR_USERNAME', 'hr')],
            $hrAttributes,
        );
    }
}

<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('AdminSeeder dilewati pada environment production. Gunakan: php artisan gsu:create-admin');

            return;
        }

        $user = User::firstOrNew(['email' => 'admin@sedekahumat.org']);
        $user->forceFill([
            'name' => 'Admin GSU',
            'password' => Hash::make('admin123456'),
            'role' => UserRole::Admin->value,
            'email_verified_at' => now(),
        ])->save();
    }
}

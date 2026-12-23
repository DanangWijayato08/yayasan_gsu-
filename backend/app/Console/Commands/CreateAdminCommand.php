<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminCommand extends Command
{
    protected $signature = 'gsu:create-admin
                            {--email= : Alamat email administrator}
                            {--name= : Nama lengkap administrator}
                            {--password= : Password baru (minimal 12 karakter)}';

    protected $description = 'Membuat atau mereset akun administrator produksi Yayasan GSU secara aman';

    public function handle(): int
    {
        $email = trim((string) ($this->option('email') ?: env('GSU_ADMIN_EMAIL') ?: $this->ask('Email administrator')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Format email tidak valid.');

            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?: env('GSU_ADMIN_NAME') ?: $this->ask('Nama administrator', 'Admin GSU')));
        $password = (string) ($this->option('password') ?: env('GSU_ADMIN_PASSWORD') ?: $this->secret('Password administrator (min. 12 karakter)'));

        if (strlen($password) < 12) {
            $this->error('Password harus terdiri dari minimal 12 karakter.');

            return self::FAILURE;
        }

        $existing = User::where('email', $email)->first();
        $oldValues = $existing ? [
            'name' => $existing->name,
            'email' => $existing->email,
            'role' => $existing->role,
        ] : null;

        $user = User::firstOrNew(['email' => $email]);
        $user->forceFill([
            'name' => $name,
            'password' => Hash::make($password),
            'role' => UserRole::Admin->value,
            'email_verified_at' => now(),
        ])->save();

        AuditLogger::record(
            action: $existing ? 'admin.reset' : 'admin.created',
            auditableType: 'users',
            auditableId: $user->id,
            oldValues: $oldValues,
            newValues: [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            userId: $user->id
        );

        $this->info(($existing ? 'Akun administrator diperbarui: ' : 'Akun administrator dibuat: ').$user->email);

        return self::SUCCESS;
    }
}

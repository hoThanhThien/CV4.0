<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class SetUserRoleCommand extends Command
{
    protected $signature = 'user:set-role {email : The email address of the user} {role=admin : Target role (admin|user)}';

    protected $description = 'Safely assign an RBAC role (admin or user) to an existing account via CLI';

    public function handle(): int
    {
        $email = trim((string) $this->argument('email'));
        $role = strtolower(trim((string) $this->argument('role')));

        if (!in_array($role, User::ALLOWED_ROLES, true)) {
            $this->error('Invalid role. Allowed roles: ' . implode(', ', User::ALLOWED_ROLES));
            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            $this->error("User not found for email: {$email}");
            return self::FAILURE;
        }

        $user->forceFill(['role' => $role])->save();
        $this->info("Updated role for {$user->email} to '{$role}'.");

        return self::SUCCESS;
    }
}

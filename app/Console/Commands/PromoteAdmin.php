<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Auth\RoleProvisioner;
use Illuminate\Console\Command;

class PromoteAdmin extends Command
{
    protected $signature = 'admin:promote {email}';

    protected $description = 'Grant administrator access to an existing account';

    public function handle(RoleProvisioner $roles, ActivityLogger $activity): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->components->error('User not found.');

            return self::FAILURE;
        }

        if ($user->hasRole('admin')) {
            $this->components->info("{$email} is already an administrator.");

            return self::SUCCESS;
        }

        $user->forceFill(['is_active' => true, 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        $user->assignRole($roles->ensure('admin'));
        $activity->log('admin.promoted', 'Existing account promoted to administrator', $user, ['email' => $email]);
        $this->components->info("Administrator access granted to {$email}.");

        return self::SUCCESS;
    }
}

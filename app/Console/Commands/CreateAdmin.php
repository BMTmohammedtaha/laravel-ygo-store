<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Auth\RoleProvisioner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email} {--name=} {--password=}';

    protected $description = 'Create a new store administrator';

    public function handle(RoleProvisioner $roles, ActivityLogger $activity): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        if (Validator::make(['email' => $email], ['email' => ['required', 'email:rfc', 'max:255']])->fails()) {
            $this->components->error('Enter a valid email address.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->components->error('An account with this email already exists. Use admin:promote to grant access.');

            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?: $this->ask('Administrator name', 'Store Admin')));
        if (Validator::make(['name' => $name], ['name' => ['required', 'string', 'max:255']])->fails()) {
            $this->components->error('Enter a valid administrator name.');

            return self::FAILURE;
        }

        $password = $this->option('password') ?: $this->secret('Password');
        $confirmation = $this->option('password') ?: $this->secret('Confirm password');
        if (Validator::make(['password' => $password, 'password_confirmation' => $confirmation], [
            'password' => ['required', 'string', 'confirmed', Password::min(12)->mixedCase()->letters()->numbers()->symbols()],
        ])->fails()) {
            $this->components->error('The password is invalid or the confirmation does not match.');

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($email, $name, $password, $roles): User {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make((string) $password),
                'is_active' => true,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole($roles->ensure('admin'));

            return $user;
        });

        $activity->log('admin.created', 'Administrator account created', $user, ['email' => $email]);
        $this->components->info("Administrator account created for {$email}. Enable two-factor authentication after signing in.");

        return self::SUCCESS;
    }
}

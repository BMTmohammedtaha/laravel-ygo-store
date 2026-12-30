<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Auth\RoleProvisioner;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Throwable;

class CreateStoreAdmin extends Command
{
    protected $signature = 'store:create-admin {email} {--name=}';

    protected $description = 'Create or promote a user as a store administrator';

    public function handle(RoleProvisioner $roles): int
    {
        $email = trim((string) $this->argument('email'));
        $emailValidation = Validator::make(['email' => $email], [
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ]);

        if ($emailValidation->fails()) {
            $this->components->error('Enter a valid email address.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();
        $providedName = trim((string) $this->option('name'));
        $name = $providedName !== '' ? $providedName : $user?->name;

        if ($name === null) {
            $name = trim((string) $this->ask('Administrator name'));
        }

        $nameValidation = Validator::make(['name' => $name], [
            'name' => ['required', 'string', 'max:255'],
        ]);

        if ($nameValidation->fails()) {
            $this->components->error('A valid administrator name is required.');

            return self::FAILURE;
        }

        $passwordHash = null;

        if ($user === null) {
            $password = $this->secret('Password');
            $confirmation = $this->secret('Confirm password');
            $passwordRule = Password::defaults();
            $passwordValidation = Validator::make([
                'password' => $password,
                'password_confirmation' => $confirmation,
            ], [
                'password' => ['required', 'string', 'confirmed', $passwordRule],
            ]);

            if ($passwordValidation->fails()) {
                $this->components->error('The password is invalid or the confirmation does not match.');

                return self::FAILURE;
            }

            $passwordHash = Hash::make((string) $password);
        }

        try {
            DB::transaction(function () use ($email, $name, $user, $passwordHash, $roles): void {
                $user ??= new User;
                $user->name = (string) $name;
                $user->email = $email;
                $user->is_active = true;
                $user->email_verified_at ??= Carbon::instance(now());

                if ($passwordHash !== null) {
                    $user->password = $passwordHash;
                }

                $user->save();
                $user->assignRole($roles->ensure('admin'));
            });
        } catch (Throwable $exception) {
            report($exception);
            $this->components->error('The administrator account could not be saved.');

            return self::FAILURE;
        }

        $this->components->info("Administrator access is ready for {$email}.");

        return self::SUCCESS;
    }
}

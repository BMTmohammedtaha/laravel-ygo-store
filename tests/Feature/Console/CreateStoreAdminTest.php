<?php

namespace Tests\Feature\Console;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateStoreAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_a_verified_admin_without_printing_password(): void
    {
        $password = 'SufficientPassword1!';

        $this->artisan('store:create-admin', ['email' => 'owner@example.test', '--name' => 'Store Owner'])
            ->expectsQuestion('Password', $password)
            ->expectsQuestion('Confirm password', $password)
            ->expectsOutputToContain('Administrator access is ready for owner@example.test.')
            ->doesntExpectOutputToContain($password)
            ->assertSuccessful();

        $user = User::query()->where('email', 'owner@example.test')->firstOrFail();

        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->isAdmin());
        $this->assertTrue(password_verify($password, $user->password));
        $this->assertSame(1, $user->roles()->where('name', 'admin')->count());
    }

    public function test_command_prompts_for_name_when_option_is_missing(): void
    {
        $password = 'SufficientPassword1!';

        $this->artisan('store:create-admin', ['email' => 'prompted@example.test'])
            ->expectsQuestion('Administrator name', 'Prompted Owner')
            ->expectsQuestion('Password', $password)
            ->expectsQuestion('Confirm password', $password)
            ->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'email' => 'prompted@example.test',
            'name' => 'Prompted Owner',
        ]);
    }

    public function test_command_promotes_existing_user_without_overwriting_password_or_duplicate_roles(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'existing@example.test',
            'password' => 'original-password',
        ]);
        $originalHash = $user->password;

        $this->artisan('store:create-admin', ['email' => $user->email, '--name' => 'Updated Name'])
            ->expectsOutputToContain('Administrator access is ready for existing@example.test.')
            ->assertSuccessful();
        $this->artisan('store:create-admin', ['email' => $user->email])
            ->assertSuccessful();

        $user->refresh();
        $this->assertSame('Updated Name', $user->name);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertSame($originalHash, $user->password);
        $this->assertSame(1, $user->roles()->where('name', 'admin')->count());
        $this->assertTrue(Role::query()->where('name', 'admin')->exists());
    }

    public function test_command_rejects_invalid_email_and_weak_password(): void
    {
        $this->artisan('store:create-admin', ['email' => 'not-an-email', '--name' => 'Owner'])
            ->expectsOutputToContain('Enter a valid email address.')
            ->assertFailed();

        $this->artisan('store:create-admin', ['email' => 'weak@example.test', '--name' => 'Owner'])
            ->expectsQuestion('Password', 'weak')
            ->expectsQuestion('Confirm password', 'weak')
            ->expectsOutputToContain('The password is invalid or the confirmation does not match.')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'weak@example.test']);
    }
}

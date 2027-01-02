<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SetPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_oauth_user_is_redirected_to_set_password_from_security_page(): void
    {
        $user = User::factory()->create(['is_oauth_user' => true]);

        $this->actingAs($user)
            ->get(route('account.security.edit'))
            ->assertRedirect(route('account.password.set'));
    }

    public function test_non_oauth_user_is_redirected_to_password_confirmation_from_security_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('account.security.edit'))
            ->assertRedirect(route('password.confirm'));
    }

    public function test_set_password_page_is_displayed_for_oauth_user(): void
    {
        $user = User::factory()->create(['is_oauth_user' => true]);

        $this->actingAs($user)
            ->get(route('account.password.set'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('account/set-password')
                ->whereType('passwordRules', 'string'),
            );
    }

    public function test_non_oauth_user_is_redirected_away_from_set_password_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('account.password.set'))
            ->assertRedirect(route('account.security.edit'));
    }

    public function test_oauth_user_can_set_password_and_access_security_page(): void
    {
        $user = User::factory()->create(['is_oauth_user' => true]);

        $this->actingAs($user)
            ->put(route('account.password.set.update'), [
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('auth.password_confirmed_at')
            ->assertRedirect(route('account.security.edit'));

        $user->refresh();
        $this->assertFalse($user->is_oauth_user);
        $this->assertTrue(Hash::check('new-password', $user->password));

        $this->actingAs($user)
            ->get(route('account.security.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('account/security'));
    }

    public function test_set_password_requires_confirmed_password(): void
    {
        $user = User::factory()->create(['is_oauth_user' => true]);

        $this->actingAs($user)
            ->from(route('account.password.set'))
            ->put(route('account.password.set.update'), [
                'password' => 'new-password',
                'password_confirmation' => 'different-password',
            ])
            ->assertSessionHasErrors('password')
            ->assertRedirect(route('account.password.set'));

        $this->assertTrue($user->refresh()->is_oauth_user);
    }

    public function test_non_oauth_user_cannot_set_password_without_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('account.password.set.update'), [
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertForbidden();

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }
}

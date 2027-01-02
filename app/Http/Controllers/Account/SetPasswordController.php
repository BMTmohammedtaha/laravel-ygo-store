<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\SetPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class SetPasswordController extends Controller
{
    public function edit(Request $request): Response|RedirectResponse
    {
        if (! $request->user()->is_oauth_user) {
            return to_route('account.security.edit');
        }

        return Inertia::render('account/set-password', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function update(SetPasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
            'is_oauth_user' => false,
        ]);

        $request->session()->put('auth.password_confirmed_at', Date::now()->unix());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Password set.')]);

        return to_route('account.security.edit');
    }
}

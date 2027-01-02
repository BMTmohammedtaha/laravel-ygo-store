<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class PasswordController extends Controller
{
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
            'is_oauth_user' => false,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Password updated.']);

        return to_route('account.profile.edit');
    }
}

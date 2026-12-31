<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('admin/account', [
            'user' => $request->user()->only(['name', 'email', 'phone', 'created_at', 'last_login_at']),
        ]);
    }
}

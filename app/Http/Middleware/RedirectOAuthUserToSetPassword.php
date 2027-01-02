<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectOAuthUserToSetPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->is_oauth_user) {
            return to_route('account.password.set');
        }

        return $next($request);
    }
}

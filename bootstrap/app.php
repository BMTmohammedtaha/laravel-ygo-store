<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SetTeamUrlDefaults;
use App\Http\Middleware\ShareCart;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO,
        );

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            SetLocale::class,
            EnsureAccountIsActive::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            ShareCart::class,
            AddLinkHeadersForPreloadedAssets::class,
            SetTeamUrlDefaults::class,
            SecurityHeaders::class,
        ]);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'active.account' => EnsureAccountIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'token', 'card_number', 'cvv', 'cvc', 'authorization']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->context(fn () => [
            'route' => request()->route()?->getName(),
            'user_id' => request()->user()?->id,
        ]);

        $exceptions->render(function (Throwable $e, Request $request) {
            if (
                $e instanceof AuthenticationException
                || $e instanceof ValidationException
                || $e instanceof HttpResponseException
                || $request->expectsJson()
                || $request->is('api/*')
            ) {
                return null;
            }

            $status = 500;

            if ($e instanceof HttpExceptionInterface) {
                $status = $e->getStatusCode();
            } elseif ($e instanceof AuthorizationException) {
                $status = $e->status() ?? 403;
            }

            $mapped = [403, 404, 419, 429, 500, 503];

            if (! in_array($status, $mapped, true)) {
                if (config('app.debug') === true) {
                    return null;
                }
            }

            $messages = [
                403 => __('errors.forbidden'),
                404 => __('errors.not_found'),
                419 => __('errors.expired'),
                429 => __('errors.rate_limit'),
                500 => __('errors.server'),
                503 => __('errors.unavailable'),
            ];

            $titles = [
                403 => __('errors.title_forbidden'),
                404 => __('errors.title_not_found'),
                419 => __('errors.title_expired'),
                429 => __('errors.title_rate_limit'),
                500 => __('errors.title_server'),
                503 => __('errors.title_unavailable'),
            ];

            $message = $messages[$status] ?? $messages[500];
            $title = $titles[$status] ?? $titles[500];

            return Inertia::render('errors/error', [
                'status' => $status,
                'title' => $title,
                'message' => $message,
            ])->toResponse($request)->setStatusCode($status);
        });
    })->create();

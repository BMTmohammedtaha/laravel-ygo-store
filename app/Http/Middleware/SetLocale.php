<?php

namespace App\Http\Middleware;

use App\Services\Content\StoreSettingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys((array) config('localization.supported', []));
        $candidates = [
            $request->user()?->locale,
            $request->session()->get('locale'),
            app(StoreSettingService::class)->get('store.default_locale'),
            config('localization.default', 'en'),
        ];

        $locale = collect($candidates)->first(fn ($candidate): bool => is_string($candidate) && in_array($candidate, $supported, true));
        $locale = is_string($locale) ? $locale : 'en';
        app()->setLocale($locale);

        return $next($request);
    }
}

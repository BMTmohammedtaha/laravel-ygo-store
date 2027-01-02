<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\OAuthAccount;
use App\Models\User;
use App\Services\OAuth\OAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Throwable;

class OAuthLoginController extends Controller
{
    public function start(Request $request, string $provider, OAuthService $oauth): RedirectResponse
    {
        try {
            $driver = $oauth->provider($provider);
        } catch (InvalidArgumentException) {
            return redirect()->route('login')->withErrors(['oauth' => 'This sign-in provider is currently unavailable.']);
        }

        $state = Str::random(48);
        $nonce = Str::random(48);
        $request->session()->put("oauth.{$provider}", ['state' => $state, 'nonce' => $nonce]);
        $request->session()->put('url.intended', $request->session()->get('url.intended', url('/')));

        return redirect()->away($driver->authorizationUrl($state, $nonce, route('login.oauth.callback', $provider)));
    }

    public function callback(Request $request, string $provider, OAuthService $oauth): RedirectResponse
    {
        $session = $request->session()->pull("oauth.{$provider}");
        if (! is_array($session) || ! is_string($request->query('state')) || ! hash_equals($session['state'] ?? '', $request->query('state'))) {
            return redirect()->route('login')->withErrors(['oauth' => 'Sign-in could not be verified. Please try again.']);
        }
        if ($request->filled('error') || ! is_string($request->query('code'))) {
            return redirect()->route('login')->withErrors(['oauth' => 'Sign-in was cancelled or could not be completed.']);
        }

        try {
            $driver = $oauth->provider($provider);
            $nonce = $session['nonce'] ?? null;
            abort_unless(is_string($nonce), 403);
            $profile = $driver->profile($request->query('code'), route('login.oauth.callback', $provider), $nonce);
            if ($provider === 'tiktok' && $profile['email'] === '' && $profile['subject'] !== '') {
                $request->session()->put('oauth.tiktok.pending_profile', ['name' => $profile['name'], 'subject' => $profile['subject']]);

                return redirect()->route('login.oauth.complete-email');
            }
            $user = $oauth->resolveUser($provider, $profile);
            abort_unless($user->is_active && ! $user->isStaff(), 403);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('login')->withErrors(['oauth' => 'Sign-in could not be completed. Please try again.']);
        }

        return redirect()->to($this->redirectAfterLogin($request, $user));

    }

    private function redirectAfterLogin(Request $request, User $user): string
    {
        $intended = $request->session()->pull('url.intended', url('/'));

        $request->session()->regenerate();

        Auth::login($user, true);

        $path = is_string($intended) ? parse_url($intended, PHP_URL_PATH) : null;
        $sameHost = is_string($intended) && parse_url($intended, PHP_URL_HOST) === parse_url(url('/'), PHP_URL_HOST);
        if (! is_string($path) || ! str_starts_with($path, '/') || ! $sameHost) {
            $intended = url('/');
        } elseif (! $user->isStaff() && str_starts_with($path, '/admin')) {
            $intended = url('/');
        }

        return $intended;
    }

    public function completeEmail(Request $request): Response|RedirectResponse
    {
        if (! is_array($request->session()->get('oauth.tiktok.pending_profile'))) {
            return redirect()->route('login')->withErrors(['oauth' => 'Start TikTok sign-in again to continue.']);
        }

        return Inertia::render('auth/oauth-email');
    }

    public function storeEmail(Request $request, OAuthService $oauth): RedirectResponse
    {
        $pending = $request->session()->pull('oauth.tiktok.pending_profile');
        abort_unless(is_array($pending) && is_string($pending['subject'] ?? null), 419);
        $data = $request->validate(['email' => ['required', 'email', 'max:255', 'unique:users,email']]);
        $user = User::query()->create([
            'name' => (string) ($pending['name'] ?? $data['email']),
            'email' => mb_strtolower($data['email']),
            'password' => Str::random(64),
            'is_active' => true,
            'is_oauth_user' => true,
        ]);
        $user->assignRole('customer');
        OAuthAccount::query()->create([
            'user_id' => $user->getKey(), 'provider' => 'tiktok',
            'provider_subject_id' => $pending['subject'], 'email' => mb_strtolower($data['email']),
        ]);
        Auth::login($user);
        $request->session()->regenerate();
        $user->sendEmailVerificationNotification();

        return redirect()->route('verification.notice')->with('status', 'Verify your email to finish creating your account.');
    }
}

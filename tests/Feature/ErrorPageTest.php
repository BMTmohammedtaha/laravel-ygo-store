<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    private function registerAbortRoute(int $status): string
    {
        $uri = '/_test/abort-'.$status.'-'.Str::lower(Str::random(8));

        Route::middleware('web')->get($uri, fn () => abort($status));

        return $uri;
    }

    public function test_unknown_url_renders_inertia_error_page_for_html_requests(): void
    {
        $response = $this->get('/definitely-not-a-real-page');

        $response->assertNotFound();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('errors/error')
            ->where('status', 404)
            ->where('title', 'Page Not Found')
            ->where('message', "The page you're looking for doesn't exist."),
        );
    }

    public function test_unknown_url_returns_json_for_json_requests(): void
    {
        $response = $this->getJson('/definitely-not-a-real-page');

        $response->assertNotFound();
        $response->assertJsonStructure(['message']);
    }

    public function test_http_error_statuses_render_the_error_page_for_html_requests(): void
    {
        foreach ([403, 404, 419, 429, 500, 503] as $status) {
            $uri = $this->registerAbortRoute($status);

            $response = $this->get($uri);

            $response->assertStatus($status);
            $response->assertInertia(fn (Assert $page) => $page
                ->component('errors/error')
                ->where('status', $status),
            );
        }
    }

    public function test_http_error_statuses_return_json_for_json_requests(): void
    {
        $uri = $this->registerAbortRoute(403);

        $response = $this->getJson($uri);

        $response->assertForbidden();
        $response->assertJsonStructure(['message']);
    }

    public function test_production_500_does_not_leak_exception_details(): void
    {
        $uri = '/_test/error-'.Str::lower(Str::random(8));

        Route::middleware('web')->get($uri, function (): never {
            throw new RuntimeException('Super secret database failure');
        });

        config(['app.debug' => false, 'logging.default' => 'null']);
        app()->detectEnvironment(fn () => 'production');

        $response = $this->get($uri);

        $response->assertStatus(500);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('errors/error')
            ->where('status', 500)
            ->where('message', 'Something went wrong on our side. Please try again later.'),
        );
        $this->assertStringNotContainsString('Super secret database failure', (string) $response->getContent());
    }
}

<?php

namespace Tests\Feature;

use App\Logging\RedactSensitiveData;
use App\Models\Banner;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Monolog\Level;
use Monolog\LogRecord;
use Tests\TestCase;

class PhaseElevenSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_responses_include_security_headers(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
    }

    public function test_sensitive_log_context_is_redacted_recursively(): void
    {
        $record = new LogRecord(
            datetime: new \DateTimeImmutable,
            channel: 'test',
            level: Level::Info,
            message: 'test',
            context: ['password' => 'secret', 'safe' => 'visible', 'order' => ['api_token' => 'token-value']],
        );

        $redacted = (new RedactSensitiveData)($record);

        $this->assertSame('[REDACTED]', $redacted->context['password']);
        $this->assertSame('visible', $redacted->context['safe']);
        $this->assertSame('[REDACTED]', $redacted->context['order']['api_token']);
    }

    public function test_static_page_cache_is_invalidated_when_page_changes(): void
    {
        Page::query()->create(['slug' => 'about', 'title' => 'First title', 'body' => 'First', 'is_published' => true]);

        $this->get('/about')->assertOk()->assertInertia(fn ($page) => $page->where('page.title', 'First title'));

        $page = Page::query()->where('slug', 'about')->firstOrFail();
        $page->title = 'Updated title';
        $page->save();

        $this->get('/about')->assertOk()->assertInertia(fn ($page) => $page->where('page.title', 'Updated title'));
    }

    public function test_homepage_cache_is_invalidated_when_banner_changes(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->has('banners', 0));

        Banner::query()->create(['title' => 'New banner', 'image_path' => 'new.webp', 'placement' => 'home_hero', 'is_active' => true]);

        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->where('banners.0.title', 'New banner'));
    }
}

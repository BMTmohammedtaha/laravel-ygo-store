<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\PrintingCodeParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PrintingCodeParserTest extends TestCase
{
    use RefreshDatabase;

    public function test_parses_code_with_language_segment(): void
    {
        $parser = app(PrintingCodeParser::class);

        $result = $parser->parse('SDK-EN009');

        $this->assertSame('SDK', $result['prefix']);
        $this->assertSame('EN', $result['language']);
        $this->assertSame('009', $result['number']);
    }

    public function test_parses_code_with_french_language(): void
    {
        $parser = app(PrintingCodeParser::class);

        $result = $parser->parse('SDK-FR009');

        $this->assertSame('SDK', $result['prefix']);
        $this->assertSame('FR', $result['language']);
        $this->assertSame('009', $result['number']);
    }

    public function test_parses_code_without_language_defaults_to_en(): void
    {
        $parser = app(PrintingCodeParser::class);

        $result = $parser->parse('SDK-009');

        $this->assertSame('SDK', $result['prefix']);
        $this->assertSame('EN', $result['language']);
        $this->assertSame('009', $result['number']);
    }

    public function test_parses_code_without_hyphen(): void
    {
        $parser = app(PrintingCodeParser::class);

        $result = $parser->parse('SDKEN009');

        $this->assertSame('SDK', $result['prefix']);
        $this->assertSame('EN', $result['language']);
        $this->assertSame('009', $result['number']);
    }

    public function test_parses_various_set_prefixes(): void
    {
        $parser = app(PrintingCodeParser::class);

        $this->assertSame('LCKC', $parser->parse('LCKC-EN008')['prefix']);
        $this->assertSame('PHRA', $parser->parse('PHRA-EN001')['prefix']);
        $this->assertSame('SAST', $parser->parse('SAST-EN050')['prefix']);
    }

    public function test_rejects_invalid_codes(): void
    {
        $parser = app(PrintingCodeParser::class);

        $this->expectException(ValidationException::class);
        $parser->parse('INVALID');
    }

    public function test_rejects_codes_with_unsupported_language(): void
    {
        $parser = app(PrintingCodeParser::class);

        $this->expectException(ValidationException::class);
        $parser->parse('SDK-XX009');
    }

    public function test_parse_or_null_returns_null_for_invalid_codes(): void
    {
        $parser = app(PrintingCodeParser::class);

        $this->assertNull($parser->parseOrNull('INVALID'));
        $this->assertNull($parser->parseOrNull('SDK-XX009'));
        $this->assertNotNull($parser->parseOrNull('SDK-EN009'));
    }
}

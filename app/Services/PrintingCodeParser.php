<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class PrintingCodeParser
{
    /** @var list<string> */
    private const LANGUAGES = ['EN', 'FR', 'DE', 'IT', 'PT', 'ES', 'JA', 'KO'];

    /**
     * @return array{prefix: string, language: string, number: string}
     */
    public function parse(string $code): array
    {
        $code = strtoupper(trim($code));

        // SDK-EN009, SDK-FR009, etc.
        if (preg_match('/^([A-Z0-9]+)-([A-Z]{2})(\d+)$/', $code, $matches) === 1
            && in_array($matches[2], self::LANGUAGES, true)) {
            return ['prefix' => $matches[1], 'language' => $matches[2], 'number' => $matches[3]];
        }

        // SDK-009 (no language segment)
        if (preg_match('/^([A-Z0-9]+)-(\d+)$/', $code, $matches) === 1) {
            return ['prefix' => $matches[1], 'language' => 'EN', 'number' => $matches[2]];
        }

        // SDKEN009 (no hyphen at all)
        if (preg_match('/^([A-Z0-9]+)([A-Z]{2})(\d+)$/', $code, $matches) === 1
            && in_array($matches[2], self::LANGUAGES, true)) {
            return ['prefix' => $matches[1], 'language' => $matches[2], 'number' => $matches[3]];
        }

        throw ValidationException::withMessages([
            'printing_code' => 'Enter a valid printing code, such as SDK-EN009, SDK-009, or SDK-FR009.',
        ]);
    }

    /** @return array{prefix: string, language: string, number: string} */
    public function parseOrNull(string $code): ?array
    {
        try {
            return $this->parse($code);
        } catch (ValidationException) {
            return null;
        }
    }
}

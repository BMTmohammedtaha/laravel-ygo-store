<?php

namespace App\Services\Images;

use App\Data\ProcessedImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class RemoteImageImporter
{
    public function __construct(private readonly ImageProcessor $images) {}

    public function store(string $url, string $directory, string $errorKey = 'product_image_url'): ProcessedImage
    {
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (($parts['scheme'] ?? '') !== 'https' || $host === '' || isset($parts['user']) || isset($parts['pass']) || filter_var($host, FILTER_VALIDATE_IP)) {
            throw ValidationException::withMessages([$errorKey => 'Use a public HTTPS image URL.']);
        }
        $addresses = gethostbynamel($host) ?: [];
        if ($addresses === [] || collect($addresses)->contains(fn (string $ip): bool => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false)) {
            throw ValidationException::withMessages([$errorKey => 'The image URL must point to a public host.']);
        }

        $temporary = tempnam(sys_get_temp_dir(), 'store_image_');
        if (! is_string($temporary)) {
            throw new RuntimeException('The image could not be staged.');
        }
        try {
            $response = Http::connectTimeout(3)->timeout(12)->withOptions(['allow_redirects' => false, 'sink' => $temporary])->get($url);
            if (! $response->successful() || filesize($temporary) === false || filesize($temporary) > 5_000_000) {
                throw ValidationException::withMessages([$errorKey => 'The image could not be downloaded or exceeds 5 MB.']);
            }
            $mime = mime_content_type($temporary);
            if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                throw ValidationException::withMessages([$errorKey => 'Use a JPEG, PNG, or WebP image URL.']);
            }

            return $this->images->storeUploadedImage(new UploadedFile($temporary, 'remote-image', $mime, null, true), $directory, ['max_bytes' => 5_000_000]);
        } finally {
            @unlink($temporary);
        }
    }
}

<?php

namespace App\Services\Images;

use App\Data\ProcessedImage;
use App\Exceptions\InvalidImageException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ImageProcessor
{
    /**
     * @param  array{max_width?: int, max_height?: int, thumbnail_width?: int, quality?: int, max_bytes?: int}  $options
     */
    public function storeUploadedImage(UploadedFile $file, string $directory, array $options = []): ProcessedImage
    {
        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            throw new RuntimeException('The GD extension with WebP support is required to process uploads.');
        }

        $directory = $this->safeDirectory($directory);
        $maxWidth = max(1, $options['max_width'] ?? 2000);
        $maxHeight = max(1, $options['max_height'] ?? 2000);
        $thumbnailWidth = max(1, $options['thumbnail_width'] ?? 400);
        $quality = min(100, max(1, $options['quality'] ?? 82));
        $maxBytes = max(1, $options['max_bytes'] ?? 12_000_000);
        $size = $file->getSize();

        if (! $file->isValid() || $size === false || $size > $maxBytes) {
            throw new InvalidImageException('The image upload is invalid or exceeds the size limit.');
        }

        $imageInfo = @getimagesize($file->getRealPath());

        if ($imageInfo === false || ! in_array($imageInfo['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new InvalidImageException('Only valid JPEG, PNG, and WebP images can be uploaded.');
        }

        [$sourceWidth, $sourceHeight] = [$imageInfo[0], $imageInfo[1]];

        if ($sourceWidth <= 0 || $sourceHeight <= 0 || $sourceWidth > 4000 || $sourceHeight > 4000) {
            throw new InvalidImageException('Image dimensions must not exceed 4000 by 4000 pixels.');
        }

        $contents = file_get_contents($file->getRealPath());
        $source = $contents === false ? false : @imagecreatefromstring($contents);

        if (! $source instanceof \GdImage) {
            throw new InvalidImageException('The uploaded file could not be decoded as an image.');
        }

        $scale = min(1, $maxWidth / $sourceWidth, $maxHeight / $sourceHeight);
        $width = max(1, (int) round($sourceWidth * $scale));
        $height = max(1, (int) round($sourceHeight * $scale));
        $primary = $this->resize($source, $width, $height);
        $thumbScale = min(1, $thumbnailWidth / $width);
        $thumbWidth = max(1, (int) round($width * $thumbScale));
        $thumbHeight = max(1, (int) round($height * $thumbScale));
        $thumbnail = $this->resize($primary, $thumbWidth, $thumbHeight);
        imagedestroy($source);

        $filename = (string) Str::ulid().'.webp';
        $path = $directory.'/'.$filename;
        $thumbPath = $directory.'/'.Str::beforeLast($filename, '.webp').'-thumb.webp';

        try {
            $primaryBytes = $this->encode($primary, $quality);
            $thumbnailBytes = $this->encode($thumbnail, $quality);
            $disk = Storage::disk('public');

            if (! $disk->put($path, $primaryBytes)) {
                throw new RuntimeException('The processed image could not be written to storage.');
            }

            if (! $disk->put($thumbPath, $thumbnailBytes)) {
                $disk->delete($path);
                throw new RuntimeException('The image thumbnail could not be written to storage.');
            }
        } finally {
            imagedestroy($primary);
            imagedestroy($thumbnail);
        }

        return new ProcessedImage(
            path: $path,
            thumbPath: $thumbPath,
            width: $width,
            height: $height,
            mime: 'image/webp',
            sizeBytes: strlen($primaryBytes),
            thumbWidth: $thumbWidth,
            thumbHeight: $thumbHeight,
        );
    }

    public function delete(?string $path): void
    {
        if ($path === null || trim($path) === '') {
            return;
        }

        $path = str_replace('\\', '/', trim($path));

        if (str_starts_with($path, '/') || preg_match('~(^|/)\.\.(/|$)~', $path) === 1) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    private function safeDirectory(string $directory): string
    {
        $directory = trim(str_replace('\\', '/', $directory), '/');

        if ($directory === '' || preg_match('~(^|/)\.\.(/|$)~', $directory) === 1 || str_contains($directory, "\0")) {
            throw new InvalidImageException('The image destination directory is invalid.');
        }

        return $directory;
    }

    private function resize(\GdImage $source, int $width, int $height): \GdImage
    {
        $target = imagecreatetruecolor(max(1, $width), max(1, $height));

        if (! $target instanceof \GdImage) {
            throw new RuntimeException('GD could not allocate an image buffer.');
        }

        imagealphablending($target, false);
        imagesavealpha($target, true);
        $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
        if ($transparent === false) {
            imagedestroy($target);
            throw new RuntimeException('GD could not allocate a transparent color.');
        }
        imagefill($target, 0, 0, $transparent);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        return $target;
    }

    private function encode(\GdImage $image, int $quality): string
    {
        ob_start();
        $encoded = imagewebp($image, null, $quality);
        $bytes = ob_get_clean();

        if (! $encoded || ! is_string($bytes) || $bytes === '') {
            throw new RuntimeException('GD could not encode the image as WebP.');
        }

        return $bytes;
    }
}

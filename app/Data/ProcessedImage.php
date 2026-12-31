<?php

namespace App\Data;

final readonly class ProcessedImage
{
    public function __construct(
        public string $path,
        public string $thumbPath,
        public int $width,
        public int $height,
        public string $mime,
        public int $sizeBytes,
        public int $thumbWidth,
        public int $thumbHeight,
    ) {}
}

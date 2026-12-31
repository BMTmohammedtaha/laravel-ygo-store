<?php

namespace Tests\Feature;

use App\Exceptions\InvalidImageException;
use App\Services\Images\ImageProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageProcessorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_stores_webp_and_thumbnail_variants(): void
    {
        Storage::fake('public');
        $image = UploadedFile::fake()->image('card.jpg', 1200, 800);
        $result = app(ImageProcessor::class)->storeUploadedImage($image, 'products');

        $this->assertSame('image/webp', $result->mime);
        $this->assertSame(1200, $result->width);
        $this->assertSame(400, $result->thumbWidth);
        Storage::disk('public')->assertExists($result->path);
        Storage::disk('public')->assertExists($result->thumbPath);
        $this->assertSame('image/webp', mime_content_type(Storage::disk('public')->path($result->path)));
    }

    public function test_it_rejects_non_image_and_unsafe_paths(): void
    {
        Storage::fake('public');
        $processor = app(ImageProcessor::class);

        try {
            $processor->storeUploadedImage(UploadedFile::fake()->create('not-image.txt', 1), 'products');
            $this->fail('Expected invalid image exception.');
        } catch (InvalidImageException) {
            $this->assertTrue(true);
        }

        try {
            $processor->storeUploadedImage(UploadedFile::fake()->image('valid.png'), '../outside');
            $this->fail('Expected invalid image exception.');
        } catch (InvalidImageException) {
            $this->assertTrue(true);
        }
    }
}

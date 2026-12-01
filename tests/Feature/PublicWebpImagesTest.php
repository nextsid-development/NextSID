<?php

namespace Tests\Feature;

use App\Models\VillageIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicWebpImagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
    }

    public function test_uploaded_png_is_served_as_lossless_cached_webp_when_the_browser_supports_it(): void
    {
        if (! extension_loaded('gd') || ! function_exists('imagewebp') || ! defined('IMG_WEBP_LOSSLESS')) {
            $this->markTestSkipped('GD with WebP support is required for this conversion test.');
        }

        Storage::fake('public');
        Storage::fake('local');

        $image = imagecreatetruecolor(32, 32);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        for ($y = 0; $y < 32; $y++) {
            for ($x = 0; $x < 32; $x++) {
                $color = imagecolorallocatealpha(
                    $image,
                    ($x * 73 + $y * 37 + $x * $y * 13) % 256,
                    ($x * 29 + $y * 83 + $x * $y * 7) % 256,
                    ($x * 47 + $y * 19 + $x * $y * 23) % 256,
                    ($x * 3 + $y * 5) % 127,
                );
                imagesetpixel($image, $x, $y, $color);
            }
        }
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);
        Storage::disk('public')->put('village-identities/desa-contoh/logo.png', $png);

        VillageIdentity::query()->create([
            'village_name' => 'Desa Contoh',
            'logo_path' => 'village-identities/desa-contoh/logo.png',
        ]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/class="brand-logo" src="([^"]+)"/', $html, $matches));
        $webpUrl = $matches[1];
        $webpResponse = $this->get($webpUrl, ['Accept' => 'image/webp,image/*']);
        $webpResponse->assertOk()->assertHeader('Content-Type', 'image/webp');

        $original = imagecreatefromstring($png);
        $converted = imagecreatefromstring($webpResponse->getContent());
        $this->assertSame(32, imagesx($converted));
        $this->assertSame(32, imagesy($converted));
        for ($y = 0; $y < 32; $y++) {
            for ($x = 0; $x < 32; $x++) {
                $originalPixel = imagecolorsforindex($original, imagecolorat($original, $x, $y));
                $convertedPixel = imagecolorsforindex($converted, imagecolorat($converted, $x, $y));
                $this->assertSame($originalPixel, $convertedPixel, "Pixel mismatch at {$x},{$y}");
            }
        }
        imagedestroy($original);
        imagedestroy($converted);

        $this->get($webpUrl, ['Accept' => 'image/webp,image/*'])
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp')
            ->assertContent($webpResponse->getContent());

        $this->get($webpUrl, ['Accept' => 'image/png,image/*'])
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertContent($png);
    }

    public function test_uploaded_jpeg_keeps_its_decoded_pixels_when_served_as_webp(): void
    {
        if (! extension_loaded('gd') || ! function_exists('imagewebp') || ! defined('IMG_WEBP_LOSSLESS')) {
            $this->markTestSkipped('GD with WebP support is required for this conversion test.');
        }

        Storage::fake('public');
        Storage::fake('local');

        $image = imagecreatetruecolor(32, 32);
        for ($y = 0; $y < 32; $y++) {
            for ($x = 0; $x < 32; $x++) {
                imagesetpixel($image, $x, $y, imagecolorallocate(
                    $image,
                    ($x * 73 + $y * 37 + $x * $y * 13) % 256,
                    ($x * 29 + $y * 83 + $x * $y * 7) % 256,
                    ($x * 47 + $y * 19 + $x * $y * 23) % 256,
                ));
            }
        }
        ob_start();
        imagejpeg($image, null, 90);
        $jpeg = ob_get_clean();
        imagedestroy($image);
        Storage::disk('public')->put('village-identities/desa-contoh/logo.jpg', $jpeg);

        VillageIdentity::query()->create([
            'village_name' => 'Desa Contoh',
            'logo_path' => 'village-identities/desa-contoh/logo.jpg',
        ]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/class="brand-logo" src="([^"]+)"/', $html, $matches));
        $webpResponse = $this->get($matches[1], ['Accept' => 'image/webp,image/*']);
        $webpResponse->assertOk()->assertHeader('Content-Type', 'image/webp');

        $original = imagecreatefromstring($jpeg);
        $converted = imagecreatefromstring($webpResponse->getContent());
        for ($y = 0; $y < 32; $y++) {
            for ($x = 0; $x < 32; $x++) {
                $originalPixel = imagecolorsforindex($original, imagecolorat($original, $x, $y));
                $convertedPixel = imagecolorsforindex($converted, imagecolorat($converted, $x, $y));
                $this->assertSame(
                    [$originalPixel['red'], $originalPixel['green'], $originalPixel['blue']],
                    [$convertedPixel['red'], $convertedPixel['green'], $convertedPixel['blue']],
                    "Pixel mismatch at {$x},{$y}",
                );
            }
        }
        imagedestroy($original);
        imagedestroy($converted);
    }

    public function test_static_gif_is_converted_to_webp_without_losing_transparency(): void
    {
        if (! extension_loaded('gd') || ! function_exists('imagewebp') || ! defined('IMG_WEBP_LOSSLESS')) {
            $this->markTestSkipped('GD with WebP support is required for this conversion test.');
        }

        Storage::fake('public');
        Storage::fake('local');
        $gif = $this->createTransparentGif();
        $imagePath = 'village-identities/desa-contoh/static.gif';
        Storage::disk('public')->put($imagePath, $gif);
        VillageIdentity::query()->create([
            'village_name' => 'Desa Contoh',
            'logo_path' => $imagePath,
        ]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/class="brand-logo" src="([^"]+)"/', $html, $matches));

        $response = $this->get($matches[1], ['Accept' => 'image/webp']);
        $response->assertOk()->assertHeader('Content-Type', 'image/webp');
        $converted = imagecreatefromstring($response->getContent());
        $transparentPixel = imagecolorsforindex($converted, imagecolorat($converted, 0, 0));
        $this->assertSame(127, $transparentPixel['alpha']);
        imagedestroy($converted);
        $this->assertStringContainsString('Desa Contoh', $html);
    }

    public function test_animated_gif_is_kept_animated_instead_of_being_flattened(): void
    {
        if (! extension_loaded('gd') || ! function_exists('imagegif')) {
            $this->markTestSkipped('GD is required for the GIF preservation test.');
        }

        Storage::fake('public');
        Storage::fake('local');
        $gif = $this->animatedGif($this->createTransparentGif());
        $imagePath = 'village-identities/desa-contoh/animated.gif';
        Storage::disk('public')->put($imagePath, $gif);
        VillageIdentity::query()->create([
            'village_name' => 'Desa Contoh',
            'logo_path' => $imagePath,
        ]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/class="brand-logo" src="([^"]+)"/', $html, $matches));

        $this->get($matches[1], ['Accept' => 'image/webp'])
            ->assertOk()
            ->assertHeader('Content-Type', 'image/gif')
            ->assertContent($gif);
    }

    public function test_webp_endpoint_rejects_an_image_path_owned_by_another_tenant(): void
    {
        $token = rtrim(strtr(base64_encode(json_encode([
            'path' => 'web-articles/another-village/article.png',
            'version' => '0-0',
        ], JSON_THROW_ON_ERROR)), '+/', '-_'), '=');

        $this->get('/media/webp/'.$token, ['Accept' => 'image/webp'])
            ->assertNotFound();
    }

    private function createTransparentGif(): string
    {
        $image = imagecreate(8, 8);
        $transparent = imagecolorallocate($image, 0, 0, 0);
        imagecolortransparent($image, $transparent);
        $red = imagecolorallocate($image, 255, 0, 0);
        imagefilledrectangle($image, 2, 2, 5, 5, $red);
        ob_start();
        imagegif($image);
        $gif = ob_get_clean();
        imagedestroy($image);

        return $gif;
    }

    private function animatedGif(string $gif): string
    {
        $offset = 13;
        $screenPacked = ord($gif[10]);
        if (($screenPacked & 0x80) !== 0) {
            $offset += 3 * (2 << ($screenPacked & 0x07));
        }

        while (ord($gif[$offset]) === 0x21) {
            $offset += 2;
            while (true) {
                $blockLength = ord($gif[$offset++]);
                if ($blockLength === 0) {
                    break;
                }
                $offset += $blockLength;
            }
        }

        $imageStart = $offset;
        $offset += 10;
        $imagePacked = ord($gif[$imageStart + 9]);
        if (($imagePacked & 0x80) !== 0) {
            $offset += 3 * (2 << ($imagePacked & 0x07));
        }
        $offset++;
        while (true) {
            $blockLength = ord($gif[$offset++]);
            if ($blockLength === 0) {
                break;
            }
            $offset += $blockLength;
        }

        $frame = substr($gif, $imageStart, $offset - $imageStart);

        return substr($gif, 0, $imageStart).$frame.$frame."\x3B";
    }
}

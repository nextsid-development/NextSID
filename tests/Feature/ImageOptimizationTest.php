<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\VillageRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'session.driver' => 'database',
            'session.connection' => 'sqlite',
        ]);
    }

    public function test_admin_can_optimize_a_tenant_image_and_restore_its_original(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Image optimization requires GD.');
        }

        Storage::fake('public');
        Storage::fake('local');
        $slug = config('villages.default');
        $path = "web-articles/{$slug}/large.png";
        $original = $this->png(1200, 600);
        Storage::disk('public')->put($path, $original);
        $this->loginAsAdministrator();

        $token = hash('sha256', $path);
        $this->get('/admin/optimasi-gambar')
            ->assertOk()
            ->assertSee('Optimasi Gambar')
            ->assertSee('Artikel / large.png')
            ->assertSee($token);

        $this->post("/admin/optimasi-gambar/{$token}/optimize")
            ->assertRedirect('/admin/optimasi-gambar');

        $optimized = Storage::disk('public')->get($path);
        $dimensions = getimagesizefromstring($optimized);
        $this->assertLessThanOrEqual(880, $dimensions[0]);
        $this->assertSame(440, $dimensions[1]);

        $backupPath = "image-optimization/{$slug}/{$token}.original";
        $this->assertSame($original, Storage::disk('local')->get($backupPath));

        $this->post("/admin/optimasi-gambar/{$token}/restore")
            ->assertRedirect('/admin/optimasi-gambar');

        $this->assertSame($original, Storage::disk('public')->get($path));
        Storage::disk('local')->assertMissing($backupPath);
    }

    public function test_operator_cannot_open_or_change_image_optimization(): void
    {
        Storage::fake('public');
        $slug = config('villages.default');
        $path = "web-articles/{$slug}/large.png";
        Storage::disk('public')->put($path, $this->png(1200, 600));
        $operator = User::factory()->create([
            'email' => 'operator@example.test',
            'password' => 'correct horse battery staple',
            'role' => 'operator',
            'is_admin' => false,
            'is_active' => true,
        ]);
        $this->loginAs($operator->email);

        $token = hash('sha256', $path);
        $this->get('/admin/optimasi-gambar')->assertForbidden();
        $this->post("/admin/optimasi-gambar/{$token}/optimize")->assertForbidden();
    }

    public function test_image_token_from_another_village_cannot_be_optimized(): void
    {
        Storage::fake('public');
        $slug = config('villages.default');
        $otherVillage = collect(app(VillageRegistry::class)->all())
            ->first(fn (array $village): bool => $village['slug'] !== $slug);
        $this->assertNotNull($otherVillage);

        $path = "web-articles/{$otherVillage['slug']}/other-village.png";
        $original = 'another village file';
        Storage::disk('public')->put($path, $original);
        $this->loginAsAdministrator();

        $this->post('/admin/optimasi-gambar/'.hash('sha256', $path).'/optimize')->assertNotFound();
        $this->assertSame($original, Storage::disk('public')->get($path));
    }

    public function test_image_inventory_is_paginated(): void
    {
        Storage::fake('public');
        $slug = config('villages.default');

        for ($number = 1; $number <= 51; $number++) {
            Storage::disk('public')->put("web-gallery/{$slug}/image-{$number}.png", 'invalid image');
        }

        $this->loginAsAdministrator();

        $this->get('/admin/optimasi-gambar')
            ->assertOk()
            ->assertSee('Halaman 1 dari 2 · 51 gambar')
            ->assertSee('/admin/optimasi-gambar?page=2');

        $this->get('/admin/optimasi-gambar?page=2')
            ->assertOk()
            ->assertSee('Halaman 2 dari 2 · 51 gambar')
            ->assertSee('image-9.png');
    }

    public function test_images_already_within_the_dimension_limit_are_not_changed(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Image optimization requires GD.');
        }

        Storage::fake('public');
        Storage::fake('local');
        $slug = config('villages.default');
        $path = "web-articles/{$slug}/small.png";
        $original = $this->png(800, 400);
        Storage::disk('public')->put($path, $original);
        $this->loginAsAdministrator();

        $token = hash('sha256', $path);
        $this->post("/admin/optimasi-gambar/{$token}/optimize")
            ->assertRedirect('/admin/optimasi-gambar');

        $this->assertSame($original, Storage::disk('public')->get($path));
        Storage::disk('local')->assertMissing("image-optimization/{$slug}/{$token}.original");
    }

    private function loginAsAdministrator(): void
    {
        $administrator = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($administrator->email);
    }

    private function loginAs(string $email): void
    {
        $response = $this->postWithCaptcha('/admin/login', [
            'email' => $email,
            'password' => 'correct horse battery staple',
        ])->assertRedirect('/admin');
        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'nextsid-'.config('villages.default').'-session');

        $this->assertNotNull($sessionCookie);
        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->disableCookieEncryption();
    }

    private function png(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        $background = imagecolorallocate($image, 40, 100, 160);
        imagefill($image, 0, 0, $background);

        ob_start();
        imagepng($image);
        $contents = ob_get_clean();
        imagedestroy($image);

        $this->assertIsString($contents);

        return $contents;
    }
}

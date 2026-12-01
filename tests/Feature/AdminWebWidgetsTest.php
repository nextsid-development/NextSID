<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VillageOfficial;
use App\Models\WebWidget;
use App\Services\PublicWebpImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminWebWidgetsTest extends TestCase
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

    public function test_admin_can_manage_safe_custom_widgets_and_system_widget_visibility(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/admin-web/widget')
            ->assertOk()
            ->assertSee('Widget portal publik')
            ->assertSee('Menu Kategori')
            ->assertSee('Aparatur Desa')
            ->assertSee('Simpan urutan')
            ->assertSee('Seret widget atau gunakan tombol naik/turun')
            ->assertSee('Segera');
        $this->get('/admin/admin-web/widget/create')
            ->assertOk()
            ->assertSee('Konten widget');
        $this->post('/admin/admin-web/widget', [
            'title' => 'Info khusus',
            'content' => '<script>alert(1)</script>'.PHP_EOL.'Informasi warga.',
            'sort_order' => 3,
            'is_active' => '1',
            'image' => UploadedFile::fake()->image('info.png'),
        ])->assertRedirect('/admin/admin-web/widget');
        $widget = WebWidget::query()->where('title', 'Info khusus')->firstOrFail();
        $this->assertSame(WebWidget::TYPE_CUSTOM, $widget->widget_type);
        $this->assertStringStartsWith('web-widgets/desa-contoh/', $widget->image_path);
        $storedPath = $widget->image_path;
        Storage::disk('public')->assertExists($storedPath);
        $this->get('/admin/admin-web/widget/'.$widget->id.'/edit')
            ->assertOk()
            ->assertSee('Ubah widget khusus');
        $response = $this->get('/artikel')
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
        $response->assertSee(app(PublicWebpImages::class)->url($storedPath), false);

        $this->put('/admin/admin-web/widget/'.$widget->id, [
            'title' => 'Info khusus',
            'content' => 'Informasi diperbarui.',
            'sort_order' => 3,
            'is_active' => '1',
            'remove_image' => '1',
        ])->assertRedirect('/admin/admin-web/widget');
        $this->assertNull($widget->fresh()->image_path);
        Storage::disk('public')->assertMissing($storedPath);

        $systemWidget = WebWidget::query()->where('widget_key', 'menu_kategori')->firstOrFail();
        $this->delete('/admin/admin-web/widget/'.$systemWidget->id)->assertNotFound();
        $this->patch('/admin/admin-web/widget/'.$systemWidget->id.'/status', [
            'is_active' => '0',
        ])->assertRedirect('/admin/admin-web/widget');
        $this->assertFalse($systemWidget->fresh()->is_active);
        $unavailableWidget = WebWidget::query()->where('widget_key', 'agenda')->firstOrFail();
        $this->patch('/admin/admin-web/widget/'.$unavailableWidget->id.'/status', [
            'is_active' => '1',
        ])->assertRedirect('/admin/admin-web/widget');
        $this->assertFalse($unavailableWidget->fresh()->is_active);
        $this->get('/artikel')
            ->assertOk()
            ->assertDontSee('Menu Kategori');

        $this->delete('/admin/admin-web/widget/'.$widget->id)
            ->assertRedirect('/admin/admin-web/widget');
        $this->assertDatabaseMissing('web_widgets', ['id' => $widget->id]);
    }

    public function test_apparatus_widget_setting_controls_name_and_position_display(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        VillageOfficial::create([
            'position' => 'Kepala Desa',
            'name' => 'Budi Santoso',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $this->loginAs($admin->email);
        $widget = WebWidget::query()->where('widget_key', 'aparatur_desa')->firstOrFail();

        $this->get('/admin/admin-web/widget/'.$widget->id.'/settings')
            ->assertOk()
            ->assertSee('Tampilkan nama dan jabatan');
        $this->put('/admin/admin-web/widget/'.$widget->id.'/settings', [
            'show_overlay' => '0',
        ])->assertRedirect('/admin/admin-web/widget');
        $this->assertFalse($widget->fresh()->settings['show_overlay']);

        $this->get('/galeri')
            ->assertOk()
            ->assertSee('Kepala Desa')
            ->assertDontSee('Budi Santoso');
    }

    public function test_admin_can_save_a_complete_widget_order_and_partial_orders_are_rejected(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $widgetIds = WebWidget::query()
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $this->assertGreaterThan(1, count($widgetIds));
        $reversedIds = array_reverse($widgetIds);

        $this->patch('/admin/admin-web/widget/order', [
            'widget_ids' => $reversedIds,
        ])->assertRedirect('/admin/admin-web/widget');

        $this->assertSame(
            $reversedIds,
            WebWidget::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all(),
        );

        $this->patch('/admin/admin-web/widget/order', [
            'widget_ids' => [$reversedIds[0]],
        ])->assertRedirect('/admin/admin-web/widget');

        $this->assertSame(
            $reversedIds,
            WebWidget::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all(),
        );
    }

    private function loginAs(string $email): void
    {
        $response = $this->postWithCaptcha('/admin/login', [
            'email' => $email,
            'password' => 'correct horse battery staple',
        ])->assertRedirect('/admin');
        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie): bool => $cookie->getName() === 'nextsid-desa-contoh-session');

        $this->assertNotNull($sessionCookie);
        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->disableCookieEncryption();
    }
}

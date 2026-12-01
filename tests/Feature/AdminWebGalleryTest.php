<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WebGalleryAlbum;
use App\Models\WebGalleryImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminWebGalleryTest extends TestCase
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

    public function test_admin_can_manage_tenant_gallery_and_publish_album_photos(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/admin-web/galeri')
            ->assertOk()
            ->assertSee('Album foto desa');
        $this->get('/admin/admin-web/galeri/create')
            ->assertOk()
            ->assertSee('Informasi album');

        $this->post('/admin/admin-web/galeri', [
            'title' => 'Kegiatan Desa',
            'slug' => '',
            'description' => 'Dokumentasi kegiatan warga.',
            'sort_order' => 1,
            'is_active' => '1',
            'is_featured' => '1',
        ])->assertRedirect('/admin/admin-web/galeri');

        $album = WebGalleryAlbum::query()->firstOrFail();
        $this->assertSame('kegiatan-desa', $album->slug);
        $this->get('/admin/admin-web/galeri/'.$album->id.'/edit')
            ->assertOk()
            ->assertSee('Ubah album galeri');
        $this->get('/admin/admin-web/galeri/'.$album->id.'/foto')
            ->assertOk()
            ->assertSee('Daftar foto');
        $this->get('/admin/admin-web/galeri/'.$album->id.'/foto/create')
            ->assertOk()
            ->assertSee('Berkas gambar');

        $this->post('/admin/admin-web/galeri/'.$album->id.'/foto', [
            'title' => 'Kerja bakti',
            'caption' => 'Warga membersihkan lingkungan.',
            'source_type' => 'upload',
            'image' => UploadedFile::fake()->image('kerja-bakti.png'),
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect('/admin/admin-web/galeri/'.$album->id.'/foto');

        $image = WebGalleryImage::query()->firstOrFail();
        $this->assertStringStartsWith('web-gallery/desa-contoh/', $image->image_path);
        $storedPath = $image->image_path;
        Storage::disk('public')->assertExists($storedPath);
        $this->get('/admin/admin-web/galeri/'.$album->id.'/foto/'.$image->id.'/edit')
            ->assertOk()
            ->assertSee('Ubah foto galeri');
        $this->get('/galeri')
            ->assertOk()
            ->assertSee('Kegiatan Desa')
            ->assertSee('/galeri/kegiatan-desa', false);
        $this->get('/galeri/kegiatan-desa')
            ->assertOk()
            ->assertSee('Kerja bakti')
            ->assertSee('Warga membersihkan lingkungan.');
        $this->get('/desa-contoh/galeri/kegiatan-desa')
            ->assertNotFound();

        $this->from('/admin/admin-web/galeri/'.$album->id.'/foto/create')
            ->post('/admin/admin-web/galeri/'.$album->id.'/foto', [
                'title' => 'Tautan berbahaya',
                'source_type' => 'url',
                'image_url' => 'javascript:alert(1)',
                'sort_order' => 2,
                'is_active' => '1',
            ])
            ->assertRedirect('/admin/admin-web/galeri/'.$album->id.'/foto/create');
        $this->assertDatabaseMissing('web_gallery_images', ['title' => 'Tautan berbahaya']);

        $this->put('/admin/admin-web/galeri/'.$album->id.'/foto/'.$image->id, [
            'title' => 'Kerja bakti',
            'caption' => 'Foto dari sumber luar.',
            'source_type' => 'url',
            'image_url' => 'https://example.com/kerja-bakti.jpg',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect('/admin/admin-web/galeri/'.$album->id.'/foto');
        $this->assertSame('url', $image->fresh()->source_type);
        Storage::disk('public')->assertMissing($storedPath);
        $this->assertSame(1, $album->images()->count());

        $deleteAlbumResponse = $this->delete('/admin/admin-web/galeri/'.$album->id);
        $deleteAlbumResponse
            ->assertRedirect('/admin/admin-web/galeri');
        $this->assertSame(
            'Album belum dapat dihapus karena masih memiliki foto.',
            $deleteAlbumResponse->getSession()->get('error'),
        );
        $this->assertDatabaseHas('web_gallery_albums', ['id' => $album->id]);

        $this->delete('/admin/admin-web/galeri/'.$album->id.'/foto/'.$image->id)
            ->assertRedirect('/admin/admin-web/galeri/'.$album->id.'/foto');
        $this->assertDatabaseMissing('web_gallery_images', ['id' => $image->id]);
        $this->delete('/admin/admin-web/galeri/'.$album->id)
            ->assertRedirect('/admin/admin-web/galeri');
        $this->assertDatabaseMissing('web_gallery_albums', ['id' => $album->id]);
    }

    public function test_inactive_albums_and_photos_are_not_exposed_publicly(): void
    {
        $album = WebGalleryAlbum::create([
            'title' => 'Album internal',
            'slug' => 'album-internal',
            'sort_order' => 1,
            'is_active' => false,
        ]);

        $this->get('/galeri')
            ->assertOk()
            ->assertDontSee('Album internal');
        $this->get('/galeri/album-internal')->assertNotFound();

        $publicAlbum = WebGalleryAlbum::create([
            'title' => 'Album umum',
            'slug' => 'album-umum',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        WebGalleryImage::create([
            'album_id' => $publicAlbum->id,
            'title' => 'Foto rahasia',
            'source_type' => 'url',
            'image_url' => 'https://example.com/foto.jpg',
            'sort_order' => 1,
            'is_active' => false,
        ]);

        $this->get('/galeri/album-umum')
            ->assertOk()
            ->assertSee('Album umum')
            ->assertDontSee('Foto rahasia');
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

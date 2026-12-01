<?php

namespace Tests\Unit;

use App\Support\TenantExtensionPaths;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class TenantExtensionPathsTest extends TestCase
{
    public function test_extension_directories_are_created_and_isolated_per_village(): void
    {
        Storage::fake('public');

        $paths = app(TenantExtensionPaths::class);
        $desaContoh = $paths->ensure('desa-contoh');
        $desaKedua = $paths->ensure('desa-kedua');
        $disk = Storage::disk('public');

        $this->assertSame('villages/desa-contoh/themes', $desaContoh['themes']);
        $this->assertSame('villages/desa-contoh/modules', $desaContoh['modules']);
        $this->assertSame('villages/desa-contoh/widgets', $desaContoh['widgets']);
        $this->assertSame('villages/desa-kedua/themes', $desaKedua['themes']);

        foreach ([$desaContoh, $desaKedua] as $villagePaths) {
            foreach (['themes', 'modules', 'widgets'] as $directory) {
                $this->assertDirectoryExists($disk->path($villagePaths[$directory]));
            }
        }
    }

    public function test_invalid_village_slug_cannot_escape_extension_root(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(TenantExtensionPaths::class)->forVillage('../other-village');
    }
}

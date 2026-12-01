<?php

namespace Tests\Feature;

use App\Models\Resident;
use App\Models\User;
use App\Models\VillageOfficial;
use App\Services\DemoTenantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Illuminate\Support\Str;
use Tests\TestCase;

class DemoTenantSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.mysql.database' => 'nextsid_demo']);
        Storage::fake('public');
    }

    public function test_it_seeds_repeatable_fictional_demo_data_with_webp_official_avatars(): void
    {
        $village = ['slug' => 'demo', 'name' => 'Desa Demo', 'database' => 'nextsid_demo'];
        $seeder = app(DemoTenantSeeder::class);

        $seeder->seed($village);
        $seeder->seed($village);

        $admin = User::query()->where('email', 'admin@admin.com')->firstOrFail();

        $this->assertSame('Administrator Demo', $admin->name);
        $this->assertTrue(Hash::check('nextsid1234', $admin->password));
        $this->assertDatabaseCount('families', 6);
        $this->assertDatabaseCount('residents', 30);
        $this->assertDatabaseCount('village_officials', 6);
        $this->assertSame(6, Resident::query()->where('family_relationship', 'kepala_keluarga')->count());
        $this->assertDatabaseHas('village_identities', [
            'village_name' => 'Desa Demo',
            'head_name' => 'Budi Santoso',
            'district_name' => 'Kuningan',
            'regency_name' => 'Kabupaten Kuningan',
            'province_name' => 'Jawa Barat',
            'logo_path' => null,
        ]);

        foreach (VillageOfficial::query()->get() as $official) {
            $this->assertNotNull($official->photo_path);
            Storage::disk('public')->assertExists($official->photo_path);
            $image = getimagesizefromstring(Storage::disk('public')->get($official->photo_path));
            $this->assertSame('image/webp', $image['mime'] ?? null);
        }
    }

    public function test_it_refuses_to_seed_any_non_demo_database(): void
    {
        config(['database.connections.mysql.database' => 'production_village']);

        $this->expectException(InvalidArgumentException::class);

        app(DemoTenantSeeder::class)->seed([
            'slug' => 'karangtawang',
            'name' => 'Desa Karangtawang',
            'database' => 'production_village',
        ]);
    }

    public function test_console_command_refuses_a_tenant_with_the_wrong_demo_identity(): void
    {
        $tenantRoot = storage_path('framework/testing/demo-seed-'.Str::uuid());
        $demoDirectory = $tenantRoot.DIRECTORY_SEPARATOR.'demo';
        File::ensureDirectoryExists($demoDirectory);
        file_put_contents($demoDirectory.DIRECTORY_SEPARATOR.'village.json', json_encode([
            'name' => 'Desa Lain',
            'database' => 'nextsid_demo',
        ], JSON_THROW_ON_ERROR));
        config(['villages.path' => $tenantRoot]);

        try {
            $this->artisan('demo:seed')
                ->expectsOutput('Perintah ini hanya untuk tenant bernama Desa Demo dengan slug demo dan database berakhiran _demo.')
                ->assertExitCode(1);

            $this->artisan('demo:migrate')
                ->expectsOutput('Perintah ini hanya untuk tenant bernama Desa Demo dengan slug demo dan database berakhiran _demo.')
                ->assertExitCode(1);
        } finally {
            File::deleteDirectory($tenantRoot);
        }
    }
}

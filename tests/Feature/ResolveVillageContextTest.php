<?php

namespace Tests\Feature;

use App\Http\Middleware\ResolveVillageContext;
use App\Support\TenantExtensionPaths;
use App\Support\VillageRegistry;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ResolveVillageContextTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $databasePaths = [];

    protected function tearDown(): void
    {
        DB::purge('mysql');
        DB::purge('tenant_fixture');

        foreach ($this->databasePaths as $path) {
            File::delete($path);
        }

        parent::tearDown();
    }

    public function test_domain_requests_use_separate_tenant_databases_without_mysql(): void
    {
        $villageA = $this->village('desa-contoh', 'desa-contoh.example.test', 'Tenant A');
        $villageB = $this->village('desa-kedua', 'desa-kedua.example.test', 'Tenant B');
        $this->useRegistry([$villageA, $villageB]);
        config([
            'database.default' => 'mysql',
            'database.connections.mysql' => $this->sqliteConnection($villageA['database']),
        ]);
        DB::purge('mysql');

        foreach ([
            ['host' => 'desa-contoh.example.test', 'village' => $villageA, 'marker' => 'Tenant A'],
            ['host' => 'desa-kedua.example.test', 'village' => $villageB, 'marker' => 'Tenant B'],
        ] as $fixture) {
            $request = Request::create('http://'.$fixture['host'].'/');
            $response = app(ResolveVillageContext::class)->handle(
                $request,
                fn (Request $request) => response()->json([
                    'slug' => $request->attributes->get('village')['slug'],
                    'marker' => DB::table('isolation_probes')->value('marker'),
                ]),
            );

            $this->assertSame([
                'slug' => $fixture['village']['slug'],
                'marker' => $fixture['marker'],
            ], json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR));
        }
    }

    public function test_slug_requests_keep_their_own_database_and_url_prefix(): void
    {
        $villageA = $this->village('desa-contoh', 'desa-contoh.example.test', 'Tenant A');
        $villageB = $this->village('desa-kedua', 'desa-kedua.example.test', 'Tenant B');
        $this->useRegistry([$villageA, $villageB]);
        config([
            'app.url' => 'http://desa-contoh.example.test',
            'database.default' => 'mysql',
            'database.connections.mysql' => $this->sqliteConnection($villageA['database']),
        ]);
        DB::purge('mysql');

        $request = Request::create('http://desa-contoh.example.test/desa-kedua');
        $route = new Route('GET', '/{village}', fn () => null);
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);
        $response = app(ResolveVillageContext::class)->handle(
            $request,
            fn (Request $request) => response()->json([
                'slug' => $request->attributes->get('village')['slug'],
                'home_path' => $request->attributes->get('village_home_path'),
                'admin_path' => $request->attributes->get('admin_path'),
                'marker' => DB::table('isolation_probes')->value('marker'),
            ]),
        );

        $this->assertSame([
            'slug' => 'desa-kedua',
            'home_path' => '/desa-kedua',
            'admin_path' => '/desa-kedua/admin',
            'marker' => 'Tenant B',
        ], json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR));
    }

    /**
     * @param  list<array{slug: string, name: string, database: string, domains: list<string>}>  $villages
     */
    private function useRegistry(array $villages): void
    {
        $registry = \Mockery::mock(VillageRegistry::class);
        $registry->shouldReceive('all')->andReturn($villages);
        $registry->shouldReceive('findByHost')
            ->andReturnUsing(fn (string $host): ?array => collect($villages)
                ->first(fn (array $village): bool => in_array($host, $village['domains'], true)));
        $registry->shouldReceive('findOrFail')
            ->with('desa-kedua')
            ->andReturn($villages[1]);
        $registry->shouldReceive('default')->andReturn($villages[0]);
        $this->app->instance(VillageRegistry::class, $registry);

        $paths = \Mockery::mock(TenantExtensionPaths::class);
        $paths->shouldReceive('ensure')->andReturn([]);
        $this->app->instance(TenantExtensionPaths::class, $paths);
    }

    /**
     * @return array{slug: string, name: string, database: string, domains: list<string>}
     */
    private function village(string $slug, string $domain, string $marker): array
    {
        $path = tempnam(sys_get_temp_dir(), 'nextsid-tenant-');
        $this->assertNotFalse($path);
        $path = (string) $path;
        $this->databasePaths[] = $path;

        config([
            'database.connections.tenant_fixture' => $this->sqliteConnection($path),
        ]);
        DB::purge('tenant_fixture');
        DB::connection('tenant_fixture')->statement(
            'CREATE TABLE isolation_probes (marker VARCHAR(100) NOT NULL)'
        );
        DB::connection('tenant_fixture')->table('isolation_probes')->insert(['marker' => $marker]);

        return [
            'slug' => $slug,
            'name' => $slug,
            'database' => $path,
            'domains' => [$domain],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sqliteConnection(string $path): array
    {
        return [
            'driver' => 'sqlite',
            'database' => $path,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ];
    }
}

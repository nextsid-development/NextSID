<?php

namespace App\Http\Middleware;

use App\Models\VillageIdentity;
use App\Models\VillageTheme;
use App\Support\TenantExtensionPaths;
use App\Support\VillageRegistry;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ResolveVillageContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $registry = app(VillageRegistry::class);

        if ($registry->all() === []) {
            return redirect('/install');
        }

        $routeVillage = $route?->parameter('village');
        $host = strtolower(rtrim($request->getHost(), '.'));
        $hostVillage = $registry->findByHost($host);

        if (
            $hostVillage === null
            && $host === strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST))
        ) {
            $hostVillage = $registry->default();
        }

        $village = is_string($routeVillage)
            ? $registry->findOrFail($routeVillage)
            : ($hostVillage ?? abort(404));
        $slug = $village['slug'];
        $usesSlugPath = is_string($routeVillage) && ($hostVillage['slug'] ?? null) !== $slug;

        $villagePrefix = Str::slug(config('app.name').'-'.$slug);
        config([
            'session.cookie' => $villagePrefix.'-session',
            'cache.prefix' => $villagePrefix.'-cache-',
        ]);

        if (config('database.default') === 'mysql') {
            config(['database.connections.mysql.database' => $village['database']]);
            DB::purge('mysql');
        }

        if (Schema::hasTable('village_identities')) {
            $identity = VillageIdentity::query()->find(1);

            if ($identity !== null) {
                $village = $identity->toVillageContext($village);
            }
        }
        $village['administrative_term'] ??= 'Desa';
        $village['subdivision_term'] ??= 'Dusun';
        $village['display_name'] ??= preg_match('/\A(Desa|Kelurahan|Nagari|Gampong|Kampung)\b/iu', (string) $village['name']) === 1
            ? $village['name']
            : 'Desa '.$village['name'];

        $request->attributes->set('village', $village);
        $request->attributes->set(
            'admin_path',
            ($usesSlugPath ? '/'.$slug : '').'/admin'
        );
        $adminPath = ($usesSlugPath ? '/'.$slug : '').'/admin';
        $request->attributes->set(
            'admin_relative_path',
            trim(Str::after($request->path(), trim($adminPath, '/')), '/')
        );
        $request->attributes->set('village_home_path', $usesSlugPath ? '/'.$slug : '/');
        app(TenantExtensionPaths::class)->ensure($slug);

        Session::forgetDrivers();
        app()->forgetInstance('session.store');
        Auth::forgetGuards();
        Cache::forgetDriver();
        app()->forgetInstance('cache.store');

        $themeSlug = Schema::hasTable('village_themes')
            ? (string) (VillageTheme::query()->where('is_active', true)->value('slug') ?: 'nextsid-ui')
            : 'nextsid-ui';
        if (preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $themeSlug) !== 1) {
            $themeSlug = 'nextsid-ui';
        }

        $viewFinder = app('view')->getFinder();
        $originalViewPaths = $viewFinder->getPaths();
        $themeViewPaths = [
            base_path($slug.'/themes/'.$themeSlug.'/views'),
            base_path('themes/'.$themeSlug.'/views'),
            base_path('themes/nextsid-ui/views'),
        ];
        $viewFinder->setPaths(array_values(array_unique([
            ...array_filter($themeViewPaths, 'is_dir'),
            ...$originalViewPaths,
        ])));

        try {
            return $next($request);
        } finally {
            $viewFinder->setPaths($originalViewPaths);
        }
    }
}

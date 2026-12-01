<?php

namespace App\Providers;

use App\Http\Controllers\Admin\WebArticleController;
use App\Http\Controllers\PublicLapakController;
use App\Http\Controllers\PublicWebGalleryController;
use App\Models\VillageIdentity;
use App\Models\VillageMapSetting;
use App\Models\WebMenuItem;
use App\Models\WebSocialLink;
use App\Models\WebTicker;
use App\Services\AdminNotificationSummary;
use App\Services\PublicWebWidgets;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        view()->composer(['layouts.admin', 'admin.*'], function (View $view): void {
            $user = request()->user();
            $adminPath = (string) request()->attributes->get('admin_path', '/admin');

            $view->with(
                'adminNotifications',
                $user === null ? [] : app(AdminNotificationSummary::class)->forUser($user, $adminPath),
            );
        });

        view()->composer('layouts.app', function (View $view): void {
            $publicMenu = [];

            if (Schema::hasTable('web_menu_items')) {
                $menuItems = WebMenuItem::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('title')
                    ->get()
                    ->groupBy(fn (WebMenuItem $item): int => (int) ($item->parent_id ?? 0));
                $buildMenu = function (int $parentId) use (&$buildMenu, $menuItems): array {
                    return $menuItems->get($parentId, collect())
                        ->map(fn (WebMenuItem $item): array => [
                            'item' => $item,
                            'children' => $buildMenu($item->getKey()),
                        ])
                        ->all();
                };
                $publicMenu = $buildMenu(0);
            }

            $socialLinks = Schema::hasTable('web_social_links')
                ? WebSocialLink::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()
                : collect();

            $footerMapConfig = null;
            $footerAreaMapConfig = null;
            $footerMapOffice = null;
            $footerMapBoundary = null;
            if (Schema::hasTable('village_identities') && Schema::hasTable('village_map_settings')) {
                $identity = VillageIdentity::query()->first();
                if ($identity !== null) {
                    $mapSettings = VillageMapSetting::query()->first() ?? new VillageMapSetting([
                        'provider' => 'osm',
                        'map_type' => '1',
                        'center_latitude' => $identity->office_latitude,
                        'center_longitude' => $identity->office_longitude,
                        'zoom' => 12,
                    ]);
                    $footerMapConfig = $mapSettings->clientConfig(
                        $identity->office_latitude,
                        $identity->office_longitude,
                    );

                    if ($identity->office_latitude !== null && $identity->office_longitude !== null) {
                        $villageContext = request()->attributes->get('village', []);
                        $footerMapOffice = [
                            'latitude' => $identity->office_latitude,
                            'longitude' => $identity->office_longitude,
                            'name' => $identity->village_name ?: ($villageContext['name'] ?? 'desa'),
                        ];
                    }

                    if ($identity->boundary_geojson !== null) {
                        $footerMapBoundary = [
                            'geojson' => $identity->boundary_geojson,
                            'fillColor' => $identity->boundary_fill_color ?: '#e7f2ff',
                            'borderColor' => $identity->boundary_border_color ?: '#206bc4',
                        ];
                    }

                    $footerAreaMapConfig = $footerMapConfig;
                    if ($footerAreaMapConfig !== null && $footerMapBoundary === null) {
                        $footerAreaMapConfig['zoom'] = max(3, (int) ($footerAreaMapConfig['zoom'] ?? 12) - 2);
                    }
                }
            }

            $tickers = Schema::hasTable('web_tickers') && Schema::hasTable('web_articles') && Schema::hasTable('web_categories')
                ? WebTicker::query()
                    ->with('article')
                    ->where('is_active', true)
                    ->where(function ($query): void {
                        $query->where('link_type', '!=', 'internal')
                            ->orWhereHas('article', function ($query): void {
                                $query->where('status', 'published')
                                    ->where('published_at', '<=', now())
                                    ->whereHas('category', fn ($query) => $query->where('is_active', true));
                            });
                    })
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                : collect();

            $view->with(compact(
                'publicMenu',
                'socialLinks',
                'tickers',
                'footerMapConfig',
                'footerAreaMapConfig',
                'footerMapOffice',
                'footerMapBoundary',
            ));
            $publicWidgets = app(PublicWebWidgets::class)->items();
            $publicWidgets = array_values(array_filter(
                $publicWidgets,
                fn (array $item): bool => ! in_array(
                    $item['widget']->widget_key,
                    PublicWebWidgets::ARTICLE_SIDEBAR_KEYS,
                    true,
                ),
            ));
            $hideGeneralWidgetsActions = [
                WebArticleController::class.'@publicIndex',
                WebArticleController::class.'@publicShow',
                PublicLapakController::class.'@show',
                PublicWebGalleryController::class.'@show',
            ];
            if (in_array(request()->route()?->getActionName(), $hideGeneralWidgetsActions, true)) {
                $publicWidgets = array_values(array_filter(
                    $publicWidgets,
                    fn (array $item): bool => ! in_array(
                        $item['widget']->widget_key,
                        PublicWebWidgets::SINGLE_PAGE_HIDDEN_KEYS,
                        true,
                    ),
                ));
            }
            if (request()->routeIs('home', 'village.home')) {
                $publicWidgets = array_values(array_filter(
                    $publicWidgets,
                    fn (array $item): bool => ! in_array($item['widget']->widget_key, [
                        ...PublicWebWidgets::SINGLE_PAGE_HIDDEN_KEYS,
                        'galeri',
                        'keuangan',
                    ], true),
                ));
            }
            $view->with('publicWidgets', $publicWidgets);
        });
    }
}

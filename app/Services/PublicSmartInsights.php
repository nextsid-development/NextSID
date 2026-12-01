<?php

namespace App\Services;

use App\Models\VillageIdentity;
use App\Models\VillageModule;
use App\Models\VillageRecord;
use App\Models\VillageTheme;
use App\Models\WebArticle;
use App\Models\WebCategory;
use App\Models\WebComment;
use App\Models\WebDailyVisitor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class PublicSmartInsights
{
    public function __construct(
        private readonly PublicPopulationInsights $populationInsights,
    ) {}

    /**
     * @param  array<string, mixed>  $village
     * @return array<string, mixed>
     */
    public function summary(
        array $village,
        string $publicPath,
        string $adminPath,
        bool $lapakEnabled,
    ): array {
        $basePath = rtrim($publicPath, '/');
        $adminPath = rtrim($adminPath, '/');
        $residentService = Schema::hasTable('village_modules')
            ? VillageModule::query()->find('layanan-mandiri')
            : null;
        $attendance = Schema::hasTable('village_modules')
            ? VillageModule::query()->find('kehadiran')
            : null;

        return [
            'date' => now()->translatedFormat('d F Y'),
            'population' => $this->populationInsights->summary(),
            'lapak' => $this->lapak($lapakEnabled),
            'visitors' => $this->visitors(),
            'articles' => $this->articles(),
            'village' => $this->village($village),
            'application' => $this->application(),
            'login' => [
                'admin' => $adminPath.'/login',
                'resident' => $basePath.'/layanan-mandiri/masuk',
                'resident_enabled' => (bool) ($residentService?->is_available && $residentService->is_enabled),
                'attendance' => $basePath.'/kehadiran',
                'attendance_enabled' => (bool) ($attendance?->is_available && $attendance->is_enabled),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function lapak(bool $enabled): array
    {
        if (! $enabled || ! Schema::hasTable('village_records')) {
            return [
                'available' => false,
                'products' => 0,
                'sellers' => 0,
                'linked_products' => 0,
                'category_count' => 0,
                'categories' => [],
            ];
        }

        $hasResidentLink = Schema::hasColumn('village_records', 'resident_id')
            && Schema::hasTable('residents');
        $columns = $hasResidentLink ? ['id', 'resident_id', 'metadata'] : ['id', 'metadata'];
        $products = VillageRecord::query()
            ->where('record_type', 'lapak-product')
            ->where('is_active', true)
            ->get($columns);
        $categories = $products
            ->map(function (VillageRecord $product): string {
                $category = trim((string) data_get($product->metadata, 'category'));

                return $category !== '' ? $category : 'Lainnya';
            })
            ->countBy()
            ->sortDesc();
        $linkedProductsQuery = $hasResidentLink
            ? VillageRecord::query()
                ->where('record_type', 'lapak-product')
                ->where('is_active', true)
                ->whereHas('resident', fn (Builder $query) => $query->where('status', 'active'))
            : null;

        return [
            'available' => true,
            'products' => $products->count(),
            'sellers' => $linkedProductsQuery ? (clone $linkedProductsQuery)->distinct()->count('resident_id') : 0,
            'linked_products' => $linkedProductsQuery?->count() ?? 0,
            'category_count' => $categories->count(),
            'categories' => $categories->take(4)
                ->map(fn (int $count, string $name): array => ['name' => $name, 'count' => $count])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function visitors(): array
    {
        if (! Schema::hasTable('web_daily_visitors')) {
            return [
                'available' => false,
                'today' => 0,
                'yesterday' => 0,
                'week' => 0,
            ];
        }

        $today = now()->startOfDay();
        $yesterday = $today->copy()->subDay();
        $weekStart = $today->copy()->subDays(6);

        return [
            'available' => true,
            'today' => $this->visitsBetween($today, $today),
            'yesterday' => $this->visitsBetween($yesterday, $yesterday),
            'week' => $this->visitsBetween($weekStart, $today),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function articles(): array
    {
        if (! Schema::hasTable('web_articles') || ! Schema::hasTable('web_categories')) {
            return [
                'available' => false,
                'published' => 0,
                'categories' => collect(),
                'category_count' => 0,
                'approved_comments' => 0,
                'comment_enabled_articles' => 0,
                'top' => collect(),
            ];
        }

        $published = $this->publishedArticles();
        $categories = WebCategory::query()
            ->where('is_active', true)
            ->withCount([
                'articles as published_articles_count' => fn (Builder $query) => $query
                    ->where('status', WebArticle::STATUS_PUBLISHED)
                    ->where('published_at', '<=', now()),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);
        $topArticles = (clone $published)
            ->with('category:id,name')
            ->orderByDesc('view_count')
            ->latest('published_at')
            ->limit(3)
            ->get(['id', 'category_id', 'title', 'slug', 'view_count']);
        $commentEnabledArticles = (clone $published)->where('comments_enabled', true)->count();
        $approvedComments = Schema::hasTable('web_comments')
            ? WebComment::query()
                ->where('status', WebComment::STATUS_APPROVED)
                ->whereHas('article', fn (Builder $query) => $query
                    ->where('status', WebArticle::STATUS_PUBLISHED)
                    ->where('published_at', '<=', now())
                    ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('is_active', true)))
                ->count()
            : 0;

        return [
            'available' => true,
            'published' => (clone $published)->count(),
            'categories' => $categories,
            'category_count' => $categories->count(),
            'approved_comments' => $approvedComments,
            'comment_enabled_articles' => $commentEnabledArticles,
            'top' => $topArticles,
        ];
    }

    /**
     * @return Builder<WebArticle>
     */
    private function publishedArticles(): Builder
    {
        return WebArticle::query()
            ->where('status', WebArticle::STATUS_PUBLISHED)
            ->where('published_at', '<=', now())
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true));
    }

    private function visitsBetween(Carbon $start, Carbon $end): int
    {
        return (int) WebDailyVisitor::query()
            ->whereDate('visit_date', '>=', $start->toDateString())
            ->whereDate('visit_date', '<=', $end->toDateString())
            ->sum('visit_count');
    }

    /**
     * @param  array<string, mixed>  $village
     * @return array<string, mixed>
     */
    private function village(array $village): array
    {
        $identity = Schema::hasTable('village_identities')
            ? VillageIdentity::query()->find(1)
            : null;
        $fields = [
            ['label' => 'Nama desa', 'value' => $identity?->village_name ?: ($village['name'] ?? null)],
            ['label' => 'Kecamatan', 'value' => $identity?->district_name ?: ($village['district'] ?? null)],
            ['label' => 'Kode desa', 'value' => $identity?->village_code],
            ['label' => 'Kode kecamatan', 'value' => $identity?->district_code],
            ['label' => 'Kabupaten/kota', 'value' => $identity?->regency_name ?: ($village['regency'] ?? null)],
            ['label' => 'Kode kabupaten/kota', 'value' => $identity?->regency_code],
            ['label' => 'Provinsi', 'value' => $identity?->province_name ?: ($village['province'] ?? null)],
            ['label' => 'Kode provinsi', 'value' => $identity?->province_code],
            ['label' => 'Kode pos', 'value' => $identity?->postal_code],
            ['label' => 'Kode BPS', 'value' => $identity?->bps_code],
            ['label' => 'Status desa', 'value' => $identity?->village_status],
            ['label' => 'Alamat kantor desa', 'value' => $identity?->office_address ?: ($village['office_address'] ?? null)],
            ['label' => 'Telepon publik', 'value' => $identity?->phone ?: ($village['phone'] ?? null)],
            ['label' => 'Email publik', 'value' => $identity?->email ?: ($village['email'] ?? null)],
            ['label' => 'Situs desa', 'value' => $identity?->website ?: ($village['website'] ?? null)],
        ];

        return ['fields' => array_values(array_filter($fields, fn (array $field): bool => filled($field['value'])))];
    }

    /**
     * @return array<string, mixed>
     */
    private function application(): array
    {
        $theme = Schema::hasTable('village_themes')
            ? VillageTheme::query()->where('is_active', true)->first()
            : null;
        $themeName = $theme?->name ?: 'NextSID UI';
        $themeVersion = ! $theme || $theme->slug === 'nextsid-ui'
            ? config('app.theme_version', '1.0.0')
            : ($theme->version ?: '—');
        $supports = data_get($theme?->manifest, 'supports', [
            'PWA',
            'SEO',
            'Mode gelap',
            'Tampilan responsif',
        ]);

        return [
            'name' => config('app.name', 'NextSID'),
            'version' => config('app.version', '—'),
            'theme' => $themeName === 'nextsid-ui' ? 'NextSID UI' : $themeName,
            'theme_version' => $themeVersion,
            'supports' => is_array($supports) ? $supports : [],
        ];
    }
}

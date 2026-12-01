<?php

namespace App\Services;

use App\Models\Resident;
use App\Models\VillageIdentity;
use App\Models\VillageOfficial;
use App\Models\VillageRecord;
use App\Models\WebArticle;
use App\Models\WebCategory;
use App\Models\WebDailyVisitor;
use App\Models\WebGalleryAlbum;
use App\Models\WebWidget;
use Illuminate\Support\Facades\Schema;

class PublicWebWidgets
{
    public const ARTICLE_SIDEBAR_KEYS = ['menu_kategori', 'arsip_artikel'];

    public const SINGLE_PAGE_HIDDEN_KEYS = ['statistik', 'aparatur_desa', 'waktu_shalat', 'cuaca'];

    /**
     * @return list<array{widget: WebWidget, data: mixed}>
     */
    public function items(): array
    {
        if (! Schema::hasTable('web_widgets')) {
            return [];
        }

        return WebWidget::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (WebWidget $widget): ?array => $this->item($widget))
            ->filter()
            ->values()
            ->all();
    }

    private function item(WebWidget $widget): ?array
    {
        if (! $widget->supportsPublicRendering()) {
            return null;
        }

        if (
            auth()->user()?->isPreviewAccount()
            && in_array($widget->widget_key, ['statistik', 'statistik_pengunjung', 'keuangan'], true)
        ) {
            return null;
        }

        if ($widget->widget_type === WebWidget::TYPE_CUSTOM) {
            return ['widget' => $widget, 'data' => null];
        }

        $data = match ($widget->widget_key) {
            'menu_kategori' => Schema::hasTable('web_categories')
                ? WebCategory::query()
                    ->whereNull('parent_id')
                    ->where('is_active', true)
                    ->with(['children' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')])
                    ->orderBy('sort_order')
                    ->get()
                : null,
            'statistik' => Schema::hasTable('residents') ? ['resident_count' => Resident::query()->count()] : null,
            'statistik_pengunjung' => Schema::hasTable('web_daily_visitors')
                ? ['visitor_count' => WebDailyVisitor::query()->sum('visit_count')]
                : null,
            'arsip_artikel' => $this->articleArchives(),
            'galeri' => Schema::hasTable('web_gallery_albums')
                ? WebGalleryAlbum::query()
                    ->where('is_active', true)
                    ->with('coverImage')
                    ->withCount('activeImages')
                    ->orderBy('sort_order')
                    ->limit(4)
                    ->get()
                : null,
            'aparatur_desa' => Schema::hasTable('village_officials')
                ? VillageOfficial::query()
                    ->with('resident')
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get()
                : null,
            'peta_wilayah_desa',
            'peta_lokasi_kantor',
            'waktu_shalat',
            'cuaca' => $this->locationData(),
            'agenda' => $this->villageRecords('agenda', 6),
            'keuangan' => $this->villageRecords('keuangan', 6),
            default => null,
        };

        if ($data === null || (is_countable($data) && count($data) === 0)) {
            return null;
        }

        return ['widget' => $widget, 'data' => $data];
    }

    private function locationData(): ?array
    {
        if (! Schema::hasTable('village_identities')) {
            return null;
        }

        $identity = VillageIdentity::query()->first();
        if ($identity === null) {
            return null;
        }

        return [
            'latitude' => $identity->office_latitude,
            'longitude' => $identity->office_longitude,
            'boundary' => $identity->boundary_geojson,
        ];
    }

    private function villageRecords(string $type, int $limit): ?array
    {
        if (! Schema::hasTable('village_records')) {
            return null;
        }

        return VillageRecord::query()
            ->where('record_type', $type)
            ->where('is_active', true)
            ->orderByDesc('record_date')
            ->orderBy('sort_order')
            ->limit($limit)
            ->get()
            ->map(function (VillageRecord $record): array {
                $metadata = is_array($record->metadata) ? $record->metadata : [];
                $amountValue = $metadata['amount'] ?? $metadata['nilai'] ?? $metadata['total'] ?? null;
                $amount = is_numeric($amountValue)
                    ? 'Rp '.number_format((float) $amountValue, 0, ',', '.')
                    : ($amountValue ? (string) $amountValue : null);

                return [
                    'title' => $record->title,
                    'description' => $record->description,
                    'date' => $record->record_date?->translatedFormat('d M Y'),
                    'amount' => $amount,
                ];
            })
            ->all();
    }

    private function articleArchives(): ?array
    {
        if (! Schema::hasTable('web_articles') || ! Schema::hasTable('web_categories')) {
            return null;
        }

        return WebArticle::query()
            ->where('status', WebArticle::STATUS_PUBLISHED)
            ->where('published_at', '<=', now())
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->latest('published_at')
            ->limit(100)
            ->get(['slug', 'title', 'published_at'])
            ->groupBy(fn (WebArticle $article): string => $article->published_at->format('Y-m'))
            ->take(12)
            ->map(fn ($articles, string $month): array => [
                'month' => $month,
                'label' => $articles->first()->published_at->translatedFormat('F Y'),
                'count' => $articles->count(),
            ])
            ->values()
            ->all();
    }
}

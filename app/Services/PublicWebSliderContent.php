<?php

namespace App\Services;

use App\Models\WebArticle;
use App\Models\WebGalleryAlbum;
use App\Models\WebSliderSetting;
use Illuminate\Support\Facades\Schema;

class PublicWebSliderContent
{
    /**
     * @return list<array{title: string, caption: string|null, image: string, url: string}>
     */
    public function slides(string $publicPath): array
    {
        if (! Schema::hasTable('web_slider_settings')) {
            return [];
        }

        $setting = WebSliderSetting::query()->first();
        if ($setting === null) {
            return [];
        }

        if (in_array($setting->source, ['latest', 'featured'], true)
            && Schema::hasTable('web_articles')
            && Schema::hasTable('web_categories')) {
            return WebArticle::query()
                ->whereNotNull('image_path')
                ->where('status', WebArticle::STATUS_PUBLISHED)
                ->where('published_at', '<=', now())
                ->whereHas('category', fn ($query) => $query->where('is_active', true))
                ->when($setting->source === 'featured', fn ($query) => $query->where('is_featured', true))
                ->orderByDesc('published_at')
                ->limit($setting->image_count)
                ->get(['title', 'excerpt', 'image_path', 'slug'])
                ->map(fn (WebArticle $article): array => [
                    'title' => $article->title,
                    'caption' => $article->excerpt,
                    'image' => app(PublicWebpImages::class)->url($article->image_path),
                    'url' => $publicPath.'/artikel/'.$article->slug,
                ])
                ->all();
        }

        if ($setting->source === 'gallery'
            && Schema::hasTable('web_gallery_albums')
            && Schema::hasTable('web_gallery_images')) {
            $album = WebGalleryAlbum::query()
                ->whereKey($setting->album_id)
                ->where('is_active', true)
                ->first();

            if ($album === null) {
                return [];
            }

            return $album->activeImages()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->limit($setting->image_count)
                ->get()
                ->map(fn ($image): array => [
                    'title' => $image->title,
                    'caption' => $image->caption,
                    'image' => $image->image_path
                        ? app(PublicWebpImages::class)->url($image->image_path)
                        : (string) $image->image_url,
                    'url' => $publicPath.'/galeri/'.$album->slug,
                ])
                ->all();
        }

        return [];
    }
}

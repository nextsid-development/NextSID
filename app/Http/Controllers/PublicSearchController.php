<?php

namespace App\Http\Controllers;

use App\Models\WebArticle;
use App\Models\WebMenuItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PublicSearchController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $query = trim((string) ($validated['q'] ?? ''));
        $publicPath = rtrim((string) $request->attributes->get('village_home_path'), '/');
        $articles = collect();
        $pages = collect();
        $features = collect();

        if ($query !== '') {
            $pattern = '%'.$query.'%';

            if (Schema::hasTable('web_articles') && Schema::hasTable('web_categories')) {
                $articles = WebArticle::query()
                    ->with('category')
                    ->where('status', WebArticle::STATUS_PUBLISHED)
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', now())
                    ->whereHas('category', fn (Builder $builder) => $builder->where('is_active', true))
                    ->where(function (Builder $builder) use ($pattern): void {
                        $builder->where('title', 'like', $pattern)
                            ->orWhere('excerpt', 'like', $pattern)
                            ->orWhere('body', 'like', $pattern);
                    })
                    ->orderByDesc('published_at')
                    ->limit(10)
                    ->get();
            }

            if (Schema::hasTable('web_menu_items')) {
                $pages = WebMenuItem::query()
                    ->where('is_active', true)
                    ->where('link_type', '!=', 'none')
                    ->where('title', 'like', $pattern)
                    ->orderBy('sort_order')
                    ->orderBy('title')
                    ->limit(10)
                    ->get()
                    ->map(function (WebMenuItem $item) use ($publicPath): array {
                        $url = (string) $item->url;

                        return [
                            'title' => $item->title,
                            'url' => $item->link_type === 'external'
                                ? $url
                                : $publicPath.'/'.ltrim($url, '/'),
                            'external' => $item->link_type === 'external',
                        ];
                    });
            }

            $features = collect(config('public-superapp', []))
                ->filter(function (array $feature) use ($query): bool {
                    $searchable = mb_strtolower(
                        (string) ($feature['label'] ?? '').' '.(string) ($feature['subtitle'] ?? ''),
                    );

                    return str_contains($searchable, mb_strtolower($query));
                })
                ->map(function (array $feature) use ($publicPath): array {
                    $href = (string) ($feature['href'] ?? '/');

                    return [
                        'title' => (string) ($feature['label'] ?? 'Fitur desa'),
                        'subtitle' => (string) ($feature['subtitle'] ?? ''),
                        'url' => $publicPath.'/'.ltrim($href, '/'),
                    ];
                })
                ->values();
        }

        return view('web.search.index', [
            'village' => $request->attributes->get('village'),
            'publicPath' => $publicPath,
            'query' => $query,
            'articles' => $articles,
            'pages' => $pages,
            'features' => $features,
        ]);
    }
}

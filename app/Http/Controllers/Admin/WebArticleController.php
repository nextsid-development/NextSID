<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebArticle;
use App\Models\WebCategory;
use App\Models\WebComment;
use App\Models\WebSiteSetting;
use App\Models\WebTicker;
use App\Services\ArticleHtmlSanitizer;
use App\Services\CaptchaChallenge;
use App\Services\PublicWebWidgets;
use App\Services\VillageImageOptimizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class WebArticleController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        if ($status === '') {
            $status = null;
        }

        if ($status !== null && ! in_array($status, [WebArticle::STATUS_DRAFT, WebArticle::STATUS_PUBLISHED], true)) {
            throw ValidationException::withMessages(['status' => 'Filter status artikel tidak valid.']);
        }

        $articles = WebArticle::query()
            ->with(['category', 'author'])
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('title', 'like', '%'.$search.'%')
                    ->orWhere('excerpt', 'like', '%'.$search.'%');
            }))
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.web.articles.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'publicPath' => rtrim((string) $request->attributes->get('village_home_path'), '/'),
            'articles' => $articles,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new WebArticle([
            'status' => WebArticle::STATUS_DRAFT,
            'comments_enabled' => true,
        ]), false);
    }

    public function store(Request $request, ArticleHtmlSanitizer $sanitizer): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['body'] = $sanitizer->sanitize($data['body']);
        $this->ensureCategoryCanBeUsed($data['category_id']);
        $imagePath = $this->storeFeaturedImage($request);
        unset($data['image'], $data['remove_image']);
        $data['image_path'] = $imagePath;
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['title']);
        $data['is_featured'] = $request->boolean('is_featured');
        $data['comments_enabled'] = $request->boolean('comments_enabled');
        $data['published_at'] = $data['status'] === WebArticle::STATUS_PUBLISHED
            ? ($data['published_at'] ?? now())
            : null;
        $data['created_by'] = $request->user()->getAuthIdentifier();

        try {
            $article = WebArticle::create($data);
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/artikel/'.$article->id.'/edit')
            ->with('status', 'Artikel berhasil disimpan.');
    }

    public function edit(Request $request, WebArticle $article): View
    {
        return $this->form($request, $article, true);
    }

    public function update(
        Request $request,
        WebArticle $article,
        VillageImageOptimizer $optimizer,
        ArticleHtmlSanitizer $sanitizer,
    ): RedirectResponse {
        $data = $this->validatedData($request, $article);
        $data['body'] = $sanitizer->sanitize($data['body']);
        $this->ensureCategoryCanBeUsed($data['category_id'], $article);
        $newImagePath = $this->storeFeaturedImage($request);
        $oldImagePath = $article->image_path;
        $removeImage = $request->boolean('remove_image');
        unset($data['image'], $data['remove_image']);
        $data['image_path'] = $newImagePath ?? ($removeImage ? null : $oldImagePath);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['title'], $article);
        $data['is_featured'] = $request->boolean('is_featured');
        $data['comments_enabled'] = $request->boolean('comments_enabled');
        $data['published_at'] = $data['status'] === WebArticle::STATUS_PUBLISHED
            ? ($data['published_at'] ?? now())
            : null;

        try {
            $article->update($data);
        } catch (Throwable $exception) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        if ($oldImagePath !== null && ($newImagePath !== null || $removeImage)) {
            $this->deleteFeaturedImage($oldImagePath, $request->attributes->get('village')['slug'], $optimizer);
        }

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/artikel/'.$article->id.'/edit')
            ->with('status', 'Artikel berhasil diperbarui.');
    }

    public function destroy(Request $request, WebArticle $article, VillageImageOptimizer $optimizer): RedirectResponse
    {
        if (WebTicker::query()->where('article_id', $article->getKey())->exists()) {
            throw ValidationException::withMessages([
                'article' => 'Artikel masih digunakan sebagai tautan teks berjalan.',
            ]);
        }

        $imagePath = $article->image_path;
        $article->delete();

        if ($imagePath !== null) {
            $this->deleteFeaturedImage($imagePath, $request->attributes->get('village')['slug'], $optimizer);
        }

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/artikel')
            ->with('status', 'Artikel berhasil dihapus.');
    }

    public function publicIndex(Request $request, PublicWebWidgets $publicWebWidgets): View
    {
        $defaultPerPage = max(1, min(50, (int) (WebSiteSetting::query()->value('articles_per_page') ?? 8)));
        $allowedPageSizes = array_values(array_unique([$defaultPerPage, 10, 20, 100]));
        $filters = $request->validate([
            'per_page' => ['sometimes', 'integer', Rule::in($allowedPageSizes)],
        ]);
        $perPage = (int) ($filters['per_page'] ?? $defaultPerPage);
        $category = null;
        $categorySlug = $request->query('kategori');

        if (filled($categorySlug)) {
            $category = WebCategory::query()
                ->where('slug', $categorySlug)
                ->where('is_active', true)
                ->firstOrFail();
        }

        $articles = $this->publishedArticles()
            ->when($category !== null, fn ($query) => $query->where('category_id', $category->getKey()))
            ->paginate($perPage)
            ->withQueryString();
        $popularArticles = $this->publishedArticles()
            ->reorder('view_count', 'desc')
            ->orderByDesc('published_at')
            ->limit(5)
            ->get();
        $randomArticles = $this->publishedArticles()
            ->reorder()
            ->inRandomOrder()
            ->limit(5)
            ->get();

        return view('web.articles.index', [
            'village' => $request->attributes->get('village'),
            'publicPath' => rtrim((string) $request->attributes->get('village_home_path'), '/'),
            'articles' => $articles,
            'categories' => WebCategory::query()
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->with(['children' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')])
                ->orderBy('sort_order')
                ->get(),
            'selectedCategory' => $category,
            'perPage' => $perPage,
            'popularArticles' => $popularArticles,
            'randomArticles' => $randomArticles,
            'articleSidebarWidgets' => $this->articleSidebarWidgets($publicWebWidgets),
        ]);
    }

    public function publicShow(
        Request $request,
        string $slug,
        PublicWebWidgets $publicWebWidgets,
        ArticleHtmlSanitizer $sanitizer,
        CaptchaChallenge $captcha,
    ): View {
        $article = $this->publishedArticles()
            ->with('author')
            ->where('slug', $slug)
            ->firstOrFail();
        $article->body = $sanitizer->sanitize((string) $article->body);

        $article->increment('view_count');

        $previousArticle = $this->publishedArticles()
            ->where(function ($query) use ($article): void {
                $query->where('published_at', '<', $article->published_at)
                    ->orWhere(function ($query) use ($article): void {
                        $query->where('published_at', $article->published_at)
                            ->where('id', '<', $article->id);
                    });
            })
            ->reorder('published_at', 'desc')
            ->orderByDesc('id')
            ->first();
        $nextArticle = $this->publishedArticles()
            ->where(function ($query) use ($article): void {
                $query->where('published_at', '>', $article->published_at)
                    ->orWhere(function ($query) use ($article): void {
                        $query->where('published_at', $article->published_at)
                            ->where('id', '>', $article->id);
                    });
            })
            ->reorder('published_at')
            ->orderBy('id')
            ->first();
        $relatedArticles = $this->publishedArticles()
            ->where('category_id', $article->category_id)
            ->whereKeyNot($article->getKey())
            ->limit(6)
            ->get();
        $popularArticles = $this->publishedArticles()
            ->whereKeyNot($article->getKey())
            ->reorder('view_count', 'desc')
            ->orderByDesc('published_at')
            ->limit(5)
            ->get();
        $randomArticles = $this->publishedArticles()
            ->whereKeyNot($article->getKey())
            ->reorder()
            ->inRandomOrder()
            ->limit(5)
            ->get();
        $articleSidebarWidgets = $this->articleSidebarWidgets($publicWebWidgets);

        return view('web.articles.show', [
            'village' => $request->attributes->get('village'),
            'publicPath' => rtrim((string) $request->attributes->get('village_home_path'), '/'),
            'article' => $article,
            'captcha' => $article->comments_enabled
                ? $captcha->issue($request, 'article-comment:'.$article->id)
                : null,
            'previousArticle' => $previousArticle,
            'nextArticle' => $nextArticle,
            'relatedArticles' => $relatedArticles,
            'popularArticles' => $popularArticles,
            'randomArticles' => $randomArticles,
            'articleSidebarWidgets' => $articleSidebarWidgets,
            'comments' => $article->comments_enabled
                ? WebComment::query()
                    ->with(['children' => fn ($query) => $query->where('status', WebComment::STATUS_APPROVED)])
                    ->where('article_id', $article->id)
                    ->whereNull('parent_id')
                    ->where('status', WebComment::STATUS_APPROVED)
                    ->oldest()
                    ->get()
                : collect(),
        ]);
    }

    private function form(Request $request, WebArticle $article, bool $editing): View
    {
        return view('admin.web.articles.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'article' => $article,
            'editing' => $editing,
            'categories' => WebCategory::query()
                ->where(function ($query) use ($article): void {
                    $query->where('is_active', true);

                    if ($article->category_id !== null) {
                        $query->orWhereKey($article->category_id);
                    }
                })
                ->with('parent')
                ->orderByRaw('parent_id is not null')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(function (WebCategory $category): WebCategory {
                    $depth = 0;
                    $parent = $category->parent;

                    while ($parent !== null) {
                        $depth++;
                        $parent = $parent->parent;
                    }

                    $status = $category->is_active ? '' : ' (nonaktif)';
                    $category->setAttribute('option_label', str_repeat('— ', $depth).$category->name.$status);

                    return $category;
                }),
        ]);
    }

    /**
     * @return array{title: string, slug: string|null, category_id: int, excerpt: string|null, body: string, status: string, published_at: string|null, is_featured: bool|string|null, comments_enabled: bool|string|null, image: UploadedFile|null, remove_image: bool|string|null}
     */
    private function validatedData(Request $request, ?WebArticle $article = null): array
    {
        $uniqueSlug = Rule::unique('web_articles', 'slug');

        if ($article !== null) {
            $uniqueSlug->ignore($article->getKey());
        }

        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', $uniqueSlug],
            'category_id' => ['required', 'integer', Rule::exists('web_categories', 'id')],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
            'body' => ['required', 'string', 'max:100000'],
            'status' => ['required', Rule::in([WebArticle::STATUS_DRAFT, WebArticle::STATUS_PUBLISHED])],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
            'comments_enabled' => ['nullable', 'boolean'],
        ]);
    }

    private function uniqueSlug(string $source, ?WebArticle $article = null): string
    {
        $base = Str::slug($source) ?: 'artikel';
        $slug = $base;
        $suffix = 2;

        while (WebArticle::query()
            ->where('slug', $slug)
            ->when($article !== null, fn ($query) => $query->whereKeyNot($article->getKey()))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function ensureCategoryCanBeUsed(int $categoryId, ?WebArticle $article = null): void
    {
        $category = WebCategory::query()->findOrFail($categoryId);

        if (! $category->is_active && $article?->category_id !== $category->getKey()) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori nonaktif tidak dapat dipilih untuk artikel baru atau dipindahkan.',
            ]);
        }
    }

    private function publishedArticles()
    {
        return WebArticle::query()
            ->with('category')
            ->where('status', WebArticle::STATUS_PUBLISHED)
            ->where('published_at', '<=', now())
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->latest('published_at');
    }

    private function articleSidebarWidgets(PublicWebWidgets $publicWebWidgets): array
    {
        return collect($publicWebWidgets->items())
            ->filter(fn (array $item): bool => in_array(
                $item['widget']->widget_key,
                PublicWebWidgets::ARTICLE_SIDEBAR_KEYS,
                true,
            ))
            ->sortBy(fn (array $item): int => (int) array_search(
                $item['widget']->widget_key,
                PublicWebWidgets::ARTICLE_SIDEBAR_KEYS,
                true,
            ))
            ->values()
            ->all();
    }

    private function storeFeaturedImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        $path = $request->file('image')->storePublicly(
            'web-articles/'.$request->attributes->get('village')['slug'],
            'public',
        );

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('The article image could not be stored.');
        }

        return $path;
    }

    private function deleteFeaturedImage(string $path, string $slug, VillageImageOptimizer $optimizer): void
    {
        $disk = Storage::disk('public');

        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException("The article image [{$path}] could not be deleted.");
        }

        $optimizer->forgetBackup($slug, $path);
    }
}

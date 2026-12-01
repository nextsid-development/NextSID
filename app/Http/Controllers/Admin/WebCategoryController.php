<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WebCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $categories = WebCategory::query()
            ->with('parent')
            ->withCount(['children', 'articles'])
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderByRaw('parent_id is not null')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();
        $categories->getCollection()->transform(function (WebCategory $category): WebCategory {
            $path = [$category->name];
            $parent = $category->parent;

            while ($parent !== null) {
                array_unshift($path, $parent->name);
                $parent = $parent->parent;
            }

            $category->setAttribute('tree_label', implode(' / ', $path));

            return $category;
        });

        return view('admin.web.categories.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'categories' => $categories,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new WebCategory, false);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $this->ensureValidParent($data['parent_id'] ?? null);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['name']);
        $data['is_active'] = $request->boolean('is_active');

        WebCategory::create($data);

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/kategori')
            ->with('status', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Request $request, WebCategory $category): View
    {
        return $this->form($request, $category, true);
    }

    public function update(Request $request, WebCategory $category): RedirectResponse
    {
        $data = $this->validatedData($request);
        $this->ensureValidParent($data['parent_id'] ?? null, $category);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['name'], $category);
        $data['is_active'] = $request->boolean('is_active');

        $category->update($data);

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/kategori')
            ->with('status', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Request $request, WebCategory $category): RedirectResponse
    {
        if ($category->children()->exists() || $category->articles()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'Kategori yang masih memiliki subkategori atau artikel tidak dapat dihapus.',
            ]);
        }

        $category->delete();

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/kategori')
            ->with('status', 'Kategori berhasil dihapus.');
    }

    private function form(Request $request, WebCategory $category, bool $editing): View
    {
        return view('admin.web.categories.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'category' => $category,
            'editing' => $editing,
            'parentCategories' => $this->parentCategories($category, $editing),
        ]);
    }

    /**
     * @return array{name: string, slug: string|null, description: string|null, parent_id: int|null, sort_order: int, is_active: bool|string|null}
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'parent_id' => ['nullable', 'integer', 'exists:web_categories,id'],
            'sort_order' => ['required', 'integer', 'between:0,1000000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    private function ensureValidParent(?int $parentId, ?WebCategory $category = null): void
    {
        if ($parentId === null) {
            return;
        }

        WebCategory::query()->findOrFail($parentId);

        if ($category !== null && in_array($parentId, $this->descendantIds($category), true)) {
            throw ValidationException::withMessages([
                'parent_id' => 'Kategori tidak dapat dipindahkan ke dirinya sendiri atau ke salah satu turunannya.',
            ]);
        }
    }

    private function parentCategories(WebCategory $category, bool $editing)
    {
        $excludedIds = $editing ? $this->descendantIds($category) : [];
        $excludedIds[] = $category->getKey();

        return WebCategory::query()
            ->with('parent')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->reject(fn (WebCategory $parent): bool => in_array($parent->getKey(), $excludedIds, true))
            ->map(function (WebCategory $parent): WebCategory {
                $depth = 0;
                $ancestor = $parent->parent;

                while ($ancestor !== null) {
                    $depth++;
                    $ancestor = $ancestor->parent;
                }

                $parent->setAttribute('option_label', str_repeat('— ', $depth).$parent->name);

                return $parent;
            });
    }

    /**
     * @return array<int, int>
     */
    private function descendantIds(WebCategory $category): array
    {
        $descendantIds = [];
        $parentIds = [$category->getKey()];
        $visitedIds = [$category->getKey()];

        while ($parentIds !== []) {
            $parentIds = WebCategory::query()
                ->whereIn('parent_id', $parentIds)
                ->whereNotIn('id', $visitedIds)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();
            $descendantIds = [...$descendantIds, ...$parentIds];
            $visitedIds = [...$visitedIds, ...$parentIds];
        }

        return $descendantIds;
    }

    private function uniqueSlug(string $source, ?WebCategory $category = null): string
    {
        $base = Str::slug($source) ?: 'kategori';
        $slug = $base;
        $suffix = 2;

        while (WebCategory::query()
            ->where('slug', $slug)
            ->when($category !== null, fn ($query) => $query->whereKeyNot($category->getKey()))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}

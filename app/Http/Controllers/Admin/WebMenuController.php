<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebMenuItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WebMenuController extends Controller
{
    public function index(Request $request): View
    {
        $items = WebMenuItem::query()
            ->with('parent')
            ->withCount('children')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->paginate(25)
            ->withQueryString();
        $items->getCollection()->transform(function (WebMenuItem $item): WebMenuItem {
            $path = [$item->title];
            $parent = $item->parent;

            while ($parent !== null) {
                array_unshift($path, $parent->title);
                $parent = $parent->parent;
            }

            $item->setAttribute('tree_label', implode(' / ', $path));

            return $item;
        });

        return view('admin.web.menu.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'items' => $items,
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new WebMenuItem, false);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $this->ensureValidParent($data['parent_id'] ?? null);
        $this->validateDestination($data);
        $data['is_active'] = $request->boolean('is_active');
        $data['open_new_tab'] = $request->boolean('open_new_tab');

        WebMenuItem::create($data);

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/menu')
            ->with('status', 'Menu berhasil ditambahkan.');
    }

    public function edit(Request $request, WebMenuItem $item): View
    {
        return $this->form($request, $item, true);
    }

    public function update(Request $request, WebMenuItem $item): RedirectResponse
    {
        $data = $this->validatedData($request);
        $this->ensureValidParent($data['parent_id'] ?? null, $item);
        $this->validateDestination($data);
        $data['is_active'] = $request->boolean('is_active');
        $data['open_new_tab'] = $request->boolean('open_new_tab');

        $item->update($data);

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/menu')
            ->with('status', 'Menu berhasil diperbarui.');
    }

    public function destroy(Request $request, WebMenuItem $item): RedirectResponse
    {
        if ($item->children()->exists()) {
            throw ValidationException::withMessages([
                'menu' => 'Menu yang masih memiliki submenu tidak dapat dihapus.',
            ]);
        }

        $item->delete();

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/menu')
            ->with('status', 'Menu berhasil dihapus.');
    }

    private function form(Request $request, WebMenuItem $item, bool $editing): View
    {
        $excludedIds = $editing ? $this->descendantIds($item) : [];
        $excludedIds[] = $item->getKey();
        $parentItems = WebMenuItem::query()
            ->with('parent')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get()
            ->reject(fn (WebMenuItem $parent): bool => in_array($parent->getKey(), $excludedIds, true))
            ->map(function (WebMenuItem $parent): WebMenuItem {
                $depth = 0;
                $ancestor = $parent->parent;

                while ($ancestor !== null) {
                    $depth++;
                    $ancestor = $ancestor->parent;
                }

                $parent->setAttribute('option_label', str_repeat('— ', $depth).$parent->title);

                return $parent;
            });

        return view('admin.web.menu.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'item' => $item,
            'editing' => $editing,
            'parentItems' => $parentItems,
        ]);
    }

    /**
     * @return array{title: string, parent_id: int|null, link_type: string, url: string|null, open_new_tab: bool|string|null, sort_order: int, is_active: bool|string|null}
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:web_menu_items,id'],
            'link_type' => ['required', Rule::in(['none', 'internal', 'external'])],
            'url' => ['nullable', 'string', 'max:500'],
            'open_new_tab' => ['nullable', 'boolean'],
            'sort_order' => ['required', 'integer', 'between:0,1000000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    private function validateDestination(array &$data): void
    {
        if ($data['link_type'] === 'none') {
            $data['url'] = null;
            $data['open_new_tab'] = false;

            return;
        }

        $url = trim((string) ($data['url'] ?? ''));

        if ($data['link_type'] === 'internal') {
            if ($url === '' || ! preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9\/_-]*\z/', $url)) {
                throw ValidationException::withMessages([
                    'url' => 'Tautan internal wajib diisi dan hanya boleh berisi huruf, angka, garis miring, tanda hubung, dan garis bawah.',
                ]);
            }

            $data['url'] = $url;

            return;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        if (! filter_var($url, FILTER_VALIDATE_URL) || ! in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
            throw ValidationException::withMessages([
                'url' => 'Tautan eksternal harus berupa URL HTTP atau HTTPS yang valid.',
            ]);
        }
    }

    private function ensureValidParent(?int $parentId, ?WebMenuItem $item = null): void
    {
        if ($parentId === null) {
            return;
        }

        WebMenuItem::query()->findOrFail($parentId);

        if ($item !== null && in_array($parentId, $this->descendantIds($item), true)) {
            throw ValidationException::withMessages([
                'parent_id' => 'Menu tidak dapat dipindahkan ke dirinya sendiri atau ke salah satu turunannya.',
            ]);
        }
    }

    /**
     * @return array<int, int>
     */
    private function descendantIds(WebMenuItem $item): array
    {
        $descendantIds = [];
        $parentIds = [$item->getKey()];
        $visitedIds = [$item->getKey()];

        while ($parentIds !== []) {
            $parentIds = WebMenuItem::query()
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
}

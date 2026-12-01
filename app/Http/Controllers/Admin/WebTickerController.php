<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebArticle;
use App\Models\WebTicker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WebTickerController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.web.tickers.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'tickers' => WebTicker::query()->with('article')->orderBy('sort_order')->latest('updated_at')->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new WebTicker(['link_type' => 'none', 'is_active' => true]), false);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $this->validateLinkTarget($data);
        $data['is_active'] = $request->boolean('is_active');

        WebTicker::create($data);

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/teks-berjalan')
            ->with('status', 'Teks berjalan berhasil ditambahkan.');
    }

    public function edit(Request $request, WebTicker $ticker): View
    {
        return $this->form($request, $ticker, true);
    }

    public function update(Request $request, WebTicker $ticker): RedirectResponse
    {
        $data = $this->validatedData($request);
        $this->validateLinkTarget($data, $ticker);
        $data['is_active'] = $request->boolean('is_active');

        $ticker->update($data);

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/teks-berjalan')
            ->with('status', 'Teks berjalan berhasil diperbarui.');
    }

    public function destroy(Request $request, WebTicker $ticker): RedirectResponse
    {
        $ticker->delete();

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/teks-berjalan')
            ->with('status', 'Teks berjalan berhasil dihapus.');
    }

    private function form(Request $request, WebTicker $ticker, bool $editing): View
    {
        $articles = WebArticle::query()
            ->where(function ($query) use ($ticker): void {
                $query->where(function ($query): void {
                    $query->where('status', WebArticle::STATUS_PUBLISHED)
                        ->where('published_at', '<=', now())
                        ->whereHas('category', fn ($query) => $query->where('is_active', true));
                });

                if ($ticker->article_id !== null) {
                    $query->orWhereKey($ticker->article_id);
                }
            })
            ->orderByDesc('published_at')
            ->get();

        return view('admin.web.tickers.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'ticker' => $ticker,
            'editing' => $editing,
            'articles' => $articles,
        ]);
    }

    /**
     * @return array{text: string, link_type: string, url: string|null, article_id: int|null, sort_order: int, is_active: bool|string|null}
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'text' => ['required', 'string', 'max:1000'],
            'link_type' => ['required', Rule::in(['none', 'internal', 'external'])],
            'url' => ['nullable', 'string', 'max:500'],
            'article_id' => ['nullable', 'integer', 'exists:web_articles,id'],
            'sort_order' => ['required', 'integer', 'between:0,1000000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    private function validateLinkTarget(array &$data, ?WebTicker $ticker = null): void
    {
        if ($data['link_type'] === 'none') {
            $data['url'] = null;
            $data['article_id'] = null;

            return;
        }

        if ($data['link_type'] === 'external') {
            $url = trim((string) ($data['url'] ?? ''));
            $scheme = parse_url($url, PHP_URL_SCHEME);

            if (! filter_var($url, FILTER_VALIDATE_URL) || ! in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
                throw ValidationException::withMessages([
                    'url' => 'Tautan eksternal harus berupa URL HTTP atau HTTPS yang valid.',
                ]);
            }

            $data['url'] = $url;
            $data['article_id'] = null;

            return;
        }

        if (empty($data['article_id'])) {
            throw ValidationException::withMessages([
                'article_id' => 'Pilih artikel yang akan ditautkan.',
            ]);
        }

        $articleIsPublished = WebArticle::query()
            ->whereKey($data['article_id'])
            ->where(function ($query) use ($ticker, $data): void {
                $query->where(function ($query): void {
                    $query->where('status', WebArticle::STATUS_PUBLISHED)
                        ->where('published_at', '<=', now())
                        ->whereHas('category', fn ($query) => $query->where('is_active', true));
                });

                if ($ticker !== null && $ticker->article_id === (int) $data['article_id']) {
                    $query->orWhereKey($ticker->article_id);
                }
            })
            ->exists();

        if (! $articleIsPublished) {
            throw ValidationException::withMessages([
                'article_id' => 'Tautan internal hanya dapat menggunakan artikel yang sedang terbit.',
            ]);
        }

        $data['url'] = null;
    }
}

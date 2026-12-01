<?php

namespace App\Http\Controllers;

use App\Models\VillageRecord;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicLapakController extends Controller
{
    public function index(Request $request): View
    {
        $query = VillageRecord::query()
            ->with('resident:id,name,status')
            ->where('record_type', 'lapak-product')
            ->where('is_active', true);

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query->where('title', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        $category = trim((string) $request->query('kategori', ''));
        if ($category !== '') {
            $query->where('metadata->category', $category);
        }

        $categories = VillageRecord::query()
            ->where('record_type', 'lapak-product')
            ->where('is_active', true)
            ->get(['metadata'])
            ->map(fn (VillageRecord $product): string => trim((string) data_get($product->metadata, 'category')))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('lapak.index', [
            'village' => $request->attributes->get('village'),
            'publicPath' => rtrim((string) $request->attributes->get('village_home_path'), '/'),
            'products' => $query
                ->orderBy('sort_order')
                ->orderByDesc('record_date')
                ->paginate(12)
                ->withQueryString(),
            'categories' => $categories,
            'search' => $search,
            'category' => $category,
        ]);
    }

    public function show(Request $request, int $record): View
    {
        $product = VillageRecord::query()
            ->with('resident:id,name,status')
            ->where('record_type', 'lapak-product')
            ->where('is_active', true)
            ->findOrFail($record);

        return view('lapak.show', [
            'village' => $request->attributes->get('village'),
            'publicPath' => rtrim((string) $request->attributes->get('village_home_path'), '/'),
            'product' => $product,
        ]);
    }
}

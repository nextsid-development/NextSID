<?php

namespace App\Http\Controllers;

use App\Models\WebGalleryAlbum;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicWebGalleryController extends Controller
{
    public function index(Request $request): View
    {
        return view('gallery.index', [
            'village' => $request->attributes->get('village'),
            'albums' => WebGalleryAlbum::query()
                ->where('is_active', true)
                ->with('coverImage')
                ->withCount('activeImages')
                ->orderBy('sort_order')
                ->orderBy('title')
                ->paginate(12),
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $album = WebGalleryAlbum::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        return view('gallery.show', [
            'village' => $request->attributes->get('village'),
            'album' => $album,
            'images' => $album->activeImages()->orderBy('sort_order')->orderBy('id')->paginate(24),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\VillageImageOptimizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ImageOptimizationController extends Controller
{
    public function index(Request $request, VillageImageOptimizer $optimizer): View
    {
        $village = $request->attributes->get('village');

        return view('admin.image-optimization.index', [
            'adminPath' => $request->attributes->get('admin_path'),
            'imagePage' => $optimizer->images($village['slug'], (int) $request->query('page', 1)),
            'village' => $village,
        ]);
    }

    public function optimize(Request $request, string $token, VillageImageOptimizer $optimizer): RedirectResponse
    {
        $slug = $request->attributes->get('village')['slug'];
        $path = $optimizer->pathForToken($slug, $token);
        abort_if($path === null, 404);

        return redirect()
            ->to($request->attributes->get('admin_path').'/optimasi-gambar')
            ->with('status', $optimizer->optimize($slug, $path));
    }

    public function restore(Request $request, string $token, VillageImageOptimizer $optimizer): RedirectResponse
    {
        $slug = $request->attributes->get('village')['slug'];
        $path = $optimizer->pathForToken($slug, $token);
        abort_if($path === null, 404);

        return redirect()
            ->to($request->attributes->get('admin_path').'/optimasi-gambar')
            ->with('status', $optimizer->restore($slug, $path));
    }
}

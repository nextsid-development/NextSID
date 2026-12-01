<?php

namespace App\Http\Controllers;

use App\Models\VillageRecord;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicDevelopmentController extends Controller
{
    public function index(Request $request): View
    {
        return view('pembangunan.index', [
            'village' => $request->attributes->get('village'),
            'publicPath' => rtrim((string) $request->attributes->get('village_home_path'), '/'),
            'projects' => VillageRecord::query()
                ->where('record_type', 'development-activity')
                ->where('is_active', true)
                ->orderByDesc('record_date')
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->paginate(9)
                ->withQueryString(),
        ]);
    }
}

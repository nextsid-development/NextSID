<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicInformationController extends Controller
{
    public function show(Request $request, string $pageKey): View
    {
        $page = config('public-information-pages.'.$pageKey);
        abort_unless(is_array($page), 404);

        $village = $request->attributes->get('village', []);
        $phone = trim((string) ($village['phone'] ?? ''));

        return view('web.information', [
            'village' => $village,
            'page' => $page,
            'phone' => $phone,
            'phoneUrl' => preg_replace('/[^0-9+]/', '', $phone),
            'email' => trim((string) ($village['email'] ?? '')),
        ]);
    }
}

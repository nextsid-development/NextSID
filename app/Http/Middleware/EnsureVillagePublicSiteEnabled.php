<?php

namespace App\Http\Middleware;

use App\Models\VillageApplicationSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureVillagePublicSiteEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Schema::hasTable('village_application_settings')) {
            return $next($request);
        }

        $setting = VillageApplicationSetting::query()->find(1);
        if ($setting === null || $setting->public_site_enabled) {
            return $next($request);
        }

        return response()
            ->view('public.maintenance', [
                'adminPath' => $request->attributes->get('admin_path'),
                'message' => $setting->maintenance_message,
                'village' => $request->attributes->get('village'),
            ], 503)
            ->header('Retry-After', '3600')
            ->header('Cache-Control', 'no-store');
    }
}

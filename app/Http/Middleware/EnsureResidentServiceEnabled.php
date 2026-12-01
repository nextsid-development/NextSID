<?php

namespace App\Http\Middleware;

use App\Models\VillageModule;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureResidentServiceEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $module = VillageModule::query()->find('layanan-mandiri');
        abort_unless($module?->is_available && $module->is_enabled, 404);

        return $next($request);
    }
}

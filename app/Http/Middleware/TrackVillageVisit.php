<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class TrackVillageVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() && Schema::hasTable('web_daily_visitors')) {
            $village = $request->attributes->get('village');
            $date = now()->toDateString();
            $sessionKey = 'public_visitor_recorded_'.$village['slug'];

            if ($request->session()->get($sessionKey) !== $date) {
                DB::table('web_daily_visitors')->insertOrIgnore([
                    'visit_date' => $date,
                    'visit_count' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('web_daily_visitors')
                    ->where('visit_date', $date)
                    ->increment('visit_count', 1, ['updated_at' => now()]);

                $request->session()->put($sessionKey, $date);
            }
        }

        return $next($request);
    }
}

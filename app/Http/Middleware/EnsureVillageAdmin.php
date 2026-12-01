<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureVillageAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guest()) {
            return redirect()->guest($request->attributes->get('admin_path').'/login');
        }

        if (! Auth::user()->canAccessAdmin()) {
            Auth::logout();

            abort(403);
        }

        return $next($request);
    }
}

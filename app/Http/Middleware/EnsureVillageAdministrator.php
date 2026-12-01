<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVillageAdministrator
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->guest($request->attributes->get('admin_path').'/login');
        }

        abort_unless($user->canAccessAdmin() && $user->isVillageAdministrator(), 403);

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Support\AdminNavigationPermissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminGroupPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->isVillageAdministrator()) {
            return $next($request);
        }

        $user->loadMissing(['userGroup.permissions', 'villageOfficial']);
        $relativePath = trim((string) $request->attributes->get('admin_relative_path', ''), '/');
        $moduleKeys = app(AdminNavigationPermissions::class)->moduleKeysForPath($relativePath);
        $actionPermission = app(AdminNavigationPermissions::class)->permissionForRequest($request);
        $requiredPermission = $actionPermission === 1 ? 1 : $actionPermission | 1;

        abort_if($moduleKeys === [], 403);
        $requiredPermission |= $requiredPermission === 1 ? 0 : 1;
        abort_unless(collect($moduleKeys)->contains(
            fn (string $moduleKey): bool => $user->hasGroupPermission($moduleKey, $requiredPermission),
        ), 403);

        if ($user->isPreviewAccount()) {
            abort_unless($actionPermission === 1, 403);
            abort_unless(
                $relativePath === '' || str_starts_with($relativePath, 'admin-web/'),
                403,
            );
            abort_if(
                preg_match('~^admin-web/(?:komentar|pengunjung)(?:/|$)~', $relativePath) === 1,
                403,
            );
        }

        if ($user->isDusunHeadAccount()) {
            $residentPath = $relativePath === 'penduduk' || str_starts_with($relativePath, 'penduduk/');
            $restrictedResidentPath = preg_match('~^penduduk/(?:impor|ekspor)(?:/|$)~', $relativePath) === 1;
            abort_unless($residentPath && ! $restrictedResidentPath, 403);
            abort_unless($user->dusun_region_id !== null && $user->village_official_id !== null, 403);
            abort_unless($user->villageOfficial?->is_active && $user->villageOfficial->isHeadOfDusun(), 403);
            abort_unless($user->dusunRegion?->type === 'dusun', 403);
        }

        return $next($request);
    }
}

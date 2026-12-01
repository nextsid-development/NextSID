<?php

namespace App\Support;

use Illuminate\Http\Request;

class AdminNavigationPermissions
{
    /**
     * @return list<string>
     */
    public function moduleKeysForPath(string $path): array
    {
        $path = trim($path, '/');

        if ($path === '') {
            return ['dashboard'];
        }

        $matches = [];

        foreach (config('admin-navigation', []) as $group) {
            $moduleKey = config('admin-navigation-groups.'.$group['label']);

            if ($moduleKey === null) {
                continue;
            }

            foreach ($group['items'] as $item) {
                $itemPath = trim((string) ($item['path'] ?? ''), '/');

                if ($itemPath !== '' && ($path === $itemPath || str_starts_with($path, $itemPath.'/'))) {
                    $matches[] = ['path' => $itemPath, 'module' => $moduleKey];
                }
            }
        }

        if ($matches === []) {
            return [];
        }

        $longestMatch = max(array_map(fn (array $match): int => strlen($match['path']), $matches));

        return array_values(array_unique(array_map(
            fn (array $match): string => $match['module'],
            array_filter($matches, fn (array $match): bool => strlen($match['path']) === $longestMatch),
        )));
    }

    public function permissionForRequest(Request $request): int
    {
        if (in_array($request->method(), ['POST'], true)) {
            return 2;
        }

        if (in_array($request->method(), ['PUT', 'PATCH'], true)) {
            return 4;
        }

        if ($request->method() === 'DELETE') {
            return 8;
        }

        $path = trim((string) $request->attributes->get('admin_relative_path', ''), '/');

        if (preg_match('~(?:^|/)(?:create|unggah|impor|input|export|ekspor|download|backup|cadangan)(?:/|$)~', $path) === 1) {
            return 2;
        }

        if (preg_match('~(?:^|/)(?:edit|settings|pengaturan)(?:/|$)~', $path) === 1) {
            return 4;
        }

        return 1;
    }
}

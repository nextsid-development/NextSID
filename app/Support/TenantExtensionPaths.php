<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class TenantExtensionPaths
{
    /**
     * @return array{root: string, themes: string, modules: string, widgets: string}
     */
    public function forVillage(string $villageSlug): array
    {
        if (preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $villageSlug) !== 1) {
            throw new InvalidArgumentException('Invalid village slug for extension storage.');
        }

        $root = 'villages/'.$villageSlug;

        return [
            'root' => $root,
            'themes' => $root.'/themes',
            'modules' => $root.'/modules',
            'widgets' => $root.'/widgets',
        ];
    }

    /**
     * @return array{root: string, themes: string, modules: string, widgets: string}
     */
    public function ensure(string $villageSlug): array
    {
        $paths = $this->forVillage($villageSlug);
        $disk = Storage::disk('public');

        foreach (['themes', 'modules', 'widgets'] as $directory) {
            File::ensureDirectoryExists($disk->path($paths[$directory]));
        }

        return $paths;
    }
}

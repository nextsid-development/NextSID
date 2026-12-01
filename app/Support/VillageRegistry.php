<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;
use UnexpectedValueException;

class VillageRegistry
{
    /**
     * @return list<array{slug: string, name: string, database: string, domains?: list<string>, district?: string, regency?: string}>
     */
    public function all(): array
    {
        $villages = [];
        $directories = [];
        $tenantRoot = (string) config('villages.path', base_path('tenants'));

        if (is_dir($tenantRoot)) {
            foreach (File::directories($tenantRoot) as $directory) {
                $directories[basename($directory)] = $directory;
            }
        }

        foreach (File::directories(base_path()) as $directory) {
            $slug = basename($directory);

            if ($slug === 'tenants' || isset($directories[$slug]) || ! is_file($directory.'/village.json')) {
                continue;
            }

            $directories[$slug] = $directory;
        }

        foreach (array_keys($directories) as $slug) {
            $village = $this->find($slug);

            if ($village !== null) {
                $villages[] = $village;
            }
        }

        usort($villages, fn (array $first, array $second): int => strcmp($first['slug'], $second['slug']));

        return $villages;
    }

    /**
     * @return array{slug: string, name: string, database: string, domains?: list<string>, district?: string, regency?: string}
     */
    public function default(): array
    {
        $slug = (string) config('villages.default');

        return $this->find($slug) ?? throw new RuntimeException(
            "The default village [{$slug}] is not configured."
        );
    }

    /**
     * @return array{slug: string, name: string, database: string, domains?: list<string>, district?: string, regency?: string}|null
     */
    public function find(string $slug): ?array
    {
        if ($slug === 'install' || ! preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug)) {
            return null;
        }

        $path = rtrim((string) config('villages.path', base_path('tenants')), DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR.$slug.DIRECTORY_SEPARATOR.'village.json';

        if (! is_file($path)) {
            $path = base_path($slug.'/village.json');

            if (! is_file($path)) {
                return null;
            }
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException("The village configuration [{$slug}] could not be read.");
        }

        try {
            $village = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new UnexpectedValueException("The village configuration [{$slug}] is invalid JSON.", previous: $exception);
        }

        if (
            ! is_array($village)
            || ! is_string($village['name'] ?? null)
            || ! is_string($village['database'] ?? null)
            || ! preg_match('/\A[a-zA-Z0-9_]+\z/', $village['database'])
            || (isset($village['domains']) && ! is_array($village['domains']))
        ) {
            throw new UnexpectedValueException("The village configuration [{$slug}] must define a valid name and database.");
        }

        $domains = [];

        foreach ($village['domains'] ?? [] as $domain) {
            if (
                ! is_string($domain)
                || ($domain !== 'localhost' && filter_var($domain, FILTER_VALIDATE_IP) === false
                    && filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false)
            ) {
                throw new UnexpectedValueException("The village configuration [{$slug}] contains an invalid domain.");
            }

            $domains[] = strtolower(rtrim($domain, '.'));
        }

        return [
            ...$village,
            'domains' => $domains,
            'slug' => $slug,
        ];
    }

    /**
     * @return array{slug: string, name: string, database: string, domains?: list<string>, district?: string, regency?: string}|null
     */
    public function findByHost(string $host): ?array
    {
        $host = strtolower(rtrim($host, '.'));
        $match = null;

        foreach ($this->all() as $village) {
            if (in_array($host, $village['domains'] ?? [], true)) {
                if ($match !== null) {
                    throw new UnexpectedValueException("The domain [{$host}] is assigned to multiple villages.");
                }

                $match = $village;
            }
        }

        return $match;
    }

    /**
     * @return array{slug: string, name: string, database: string, domains?: list<string>, district?: string, regency?: string}
     */
    public function findOrFail(string $slug): array
    {
        $village = $this->find($slug);

        abort_if($village === null, 404);

        return $village;
    }
}

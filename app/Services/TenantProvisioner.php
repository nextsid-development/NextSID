<?php

namespace App\Services;

use App\Models\User;
use App\Support\VillageRegistry;
use Dotenv\Dotenv;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class TenantProvisioner
{
    public function __construct(private readonly VillageRegistry $villages) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $domains
     */
    public function installFirstTenant(array $data, array $domains): void
    {
        if ($this->villages->all() !== []) {
            abort(404);
        }

        $this->provision($data, $domains, true);
    }

    public function hasPlatformPassword(): bool
    {
        return is_file($this->platformPasswordPath());
    }

    public function initializePlatformPassword(string $password): void
    {
        $path = $this->platformPasswordPath();
        File::ensureDirectoryExists(dirname($path));

        if (is_file($path)) {
            throw ValidationException::withMessages([
                'platform_password' => 'Kunci pengelola platform sudah pernah dibuat.',
            ]);
        }

        if (file_put_contents($path, Hash::make($password), LOCK_EX) === false) {
            throw new RuntimeException('Kunci pengelola platform tidak dapat disimpan di penyimpanan privat.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $domains
     */
    public function addTenant(array $data, array $domains, string $platformPassword): void
    {
        if (! $this->hasPlatformPassword() || ! Hash::check($platformPassword, (string) file_get_contents($this->platformPasswordPath()))) {
            throw ValidationException::withMessages([
                'platform_password' => 'Kunci pengelola platform tidak sesuai.',
            ]);
        }

        $this->provision($data, $domains, false);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $domains
     */
    private function provision(array $data, array $domains, bool $firstInstall): void
    {
        $slug = (string) $data['slug'];
        $database = (string) $data['database'];

        $lockPath = storage_path('app/private/tenant-provisioning.lock');
        File::ensureDirectoryExists(dirname($lockPath));
        $lock = fopen($lockPath, 'c');

        if ($lock === false) {
            throw new RuntimeException('Folder penyimpanan privat tidak dapat ditulis untuk proses instalasi.');
        }

        if (! flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);

            throw ValidationException::withMessages([
                'database' => 'Proses pemasangan tenant lain sedang berlangsung. Coba kembali beberapa saat lagi.',
            ]);
        }

        $originalDefault = config('database.default');
        $originalMysql = config('database.connections.mysql');
        $connectionConfig = $firstInstall
            ? $this->initialConnectionConfig($data)
            : $originalMysql;

        try {
            if ($firstInstall && $this->villages->all() !== []) {
                abort(404);
            }

            if ($this->villages->find($slug) !== null || is_file(base_path($slug.'/village.json'))) {
                throw ValidationException::withMessages([
                    'slug' => 'Slug desa tersebut sudah digunakan.',
                ]);
            }

            $configuredVillages = $this->villages->all();

            if (collect($configuredVillages)->contains(fn (array $village): bool => $village['database'] === $database)) {
                throw ValidationException::withMessages([
                    'database' => 'Database tersebut sudah dipakai tenant lain.',
                ]);
            }

            $existingDomains = collect($configuredVillages)
                ->flatMap(fn (array $village): array => $village['domains'] ?? [])
                ->map(fn (string $domain): string => strtolower($domain));

            foreach ($domains as $domain) {
                if ($existingDomains->contains(strtolower($domain))) {
                    throw ValidationException::withMessages([
                        'domains' => "Domain {$domain} sudah dipetakan ke tenant lain.",
                    ]);
                }
            }

            $this->assertProgressMatches($slug, $database);
            $this->configureProvisionerConnection($connectionConfig);
            $server = DB::connection('tenant_provisioner');
            $server->getPdo();

            $databaseExists = $server->selectOne(
                'SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?',
                [$database]
            ) !== null;

            $tables = $databaseExists
                ? $server->select(
                    'SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ?',
                    [$database]
                )
                : [];

            if ($tables !== [] && ! $this->hasMatchingProgress($slug, $database)) {
                throw ValidationException::withMessages([
                    'database' => 'Database harus kosong. NextSID tidak akan menimpa data yang sudah ada.',
                ]);
            }

            if (! $databaseExists) {
                if (! (bool) ($data['create_database'] ?? false)) {
                    throw ValidationException::withMessages([
                        'database' => 'Database belum ada. Buat database melalui panel hosting atau izinkan installer membuatnya.',
                    ]);
                }

                $server->statement(
                    'CREATE DATABASE `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
                );
            }

            $this->writeProgress($slug, $database);

            if ($firstInstall) {
                $this->writeInitialEnvironment($data, $slug);
                $this->ensurePublicStorageLink();
            }

            config([
                'database.default' => 'mysql',
                'database.connections.mysql' => [
                    ...$connectionConfig,
                    'url' => null,
                    'database' => $database,
                ],
            ]);
            DB::purge('mysql');

            $exitCode = Artisan::call('migrate', [
                '--database' => 'mysql',
                '--force' => true,
                '--no-interaction' => true,
            ]);

            if ($exitCode !== 0) {
                throw new RuntimeException('Migrasi database gagal. Periksa log aplikasi dan coba lagi dengan slug serta database yang sama.');
            }

            if (! User::query()->where('email', $data['admin_email'])->exists()) {
                User::query()->create([
                    'name' => $data['admin_name'],
                    'email' => $data['admin_email'],
                    'password' => $data['admin_password'],
                    'is_admin' => true,
                    'role' => 'administrator',
                    'is_active' => true,
                ]);
            }

            if ($firstInstall) {
                $this->writeInitialPlatformPassword((string) $data['platform_password']);
            }

            $this->writeVillageConfiguration($data, $domains);
            $this->clearProgress();
        } finally {
            DB::purge('tenant_provisioner');
            DB::purge('mysql');
            config([
                'database.default' => $originalDefault,
                'database.connections.mysql' => $originalMysql,
            ]);
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function initialConnectionConfig(array $data): array
    {
        return [
            ...config('database.connections.mysql'),
            'url' => null,
            'host' => $data['db_host'],
            'port' => (string) $data['db_port'],
            'database' => null,
            'username' => $data['db_username'],
            'password' => $data['db_password'] ?? '',
        ];
    }

    /**
     * @param  array<string, mixed>  $connectionConfig
     */
    private function configureProvisionerConnection(array $connectionConfig): void
    {
        config([
            'database.connections.tenant_provisioner' => [
                ...$connectionConfig,
                'url' => null,
                'database' => null,
            ],
        ]);
        DB::purge('tenant_provisioner');
    }

    private function assertProgressMatches(string $slug, string $database): void
    {
        $progress = $this->readProgress();

        if ($progress === null) {
            return;
        }

        $completedVillage = $this->villages->find((string) ($progress['slug'] ?? ''));

        if (
            $completedVillage !== null
            && $completedVillage['database'] === ($progress['database'] ?? null)
        ) {
            $this->clearProgress();

            return;
        }

        if (($progress['slug'] ?? null) !== $slug || ($progress['database'] ?? null) !== $database) {
            throw ValidationException::withMessages([
                'database' => 'Pemasangan sebelumnya belum selesai. Ulangi dengan slug dan database yang sama agar proses dapat dilanjutkan dengan aman.',
            ]);
        }
    }

    private function hasMatchingProgress(string $slug, string $database): bool
    {
        $progress = $this->readProgress();

        return ($progress['slug'] ?? null) === $slug
            && ($progress['database'] ?? null) === $database;
    }

    private function writeProgress(string $slug, string $database): void
    {
        $path = storage_path('app/private/tenant-provisioning.json');
        $contents = json_encode([
            'slug' => $slug,
            'database' => $database,
            'started_at' => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            throw new RuntimeException('Status pemasangan tidak dapat disimpan pada penyimpanan privat.');
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readProgress(): ?array
    {
        $path = storage_path('app/private/tenant-provisioning.json');

        if (! is_file($path)) {
            return null;
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException('Status pemasangan tenant tidak dapat dibaca.');
        }

        $progress = json_decode($contents, true);

        if (! is_array($progress)) {
            throw new RuntimeException('Status pemasangan tenant tidak valid.');
        }

        return $progress;
    }

    private function clearProgress(): void
    {
        $path = storage_path('app/private/tenant-provisioning.json');

        if (is_file($path) && ! File::delete($path)) {
            throw new RuntimeException('Tenant berhasil dibuat, tetapi status pemasangan tidak dapat dibersihkan.');
        }
    }

    private function writeInitialPlatformPassword(string $password): void
    {
        $path = $this->platformPasswordPath();
        File::ensureDirectoryExists(dirname($path));

        if (is_file($path)) {
            $storedHash = file_get_contents($path);

            if (! is_string($storedHash) || ! Hash::check($password, $storedHash)) {
                throw ValidationException::withMessages([
                    'platform_password' => 'Kunci pengelola platform sudah ada dan berbeda dari nilai yang dimasukkan.',
                ]);
            }

            return;
        }

        if (file_put_contents($path, Hash::make($password), LOCK_EX) === false) {
            throw new RuntimeException('Kunci pengelola platform tidak dapat disimpan di penyimpanan privat.');
        }
    }

    private function platformPasswordPath(): string
    {
        return storage_path('app/private/platform-provisioner.hash');
    }

    private function ensurePublicStorageLink(): void
    {
        $link = public_path('storage');
        $target = storage_path('app/public');

        if (realpath($link) === realpath($target)) {
            return;
        }

        if (file_exists($link) || is_link($link)) {
            throw new RuntimeException('public/storage sudah ada tetapi tidak mengarah ke storage/app/public.');
        }

        File::link($target, $link);
        clearstatcache(true, $link);

        if (realpath($link) !== realpath($target)) {
            throw new RuntimeException('Tautan public/storage gagal dibuat. Periksa izin folder public dan dukungan symlink pada hosting.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function writeInitialEnvironment(array $data, string $slug): void
    {
        $path = base_path('.env');

        if (! is_file($path)) {
            $examplePath = base_path('.env.example');

            if (! is_file($examplePath) || ! File::copy($examplePath, $path)) {
                throw new RuntimeException('Berkas .env tidak tersedia dan tidak dapat dibuat dari .env.example.');
            }
        }

        $contents = file_get_contents($path);

        if ($contents === false || ! is_writable($path)) {
            throw new RuntimeException('Berkas .env tidak dapat dibaca atau ditulis oleh installer.');
        }

        $parsed = Dotenv::parse($contents);
        $appKey = (string) ($parsed['APP_KEY'] ?? config('app.key') ?? '');
        $appKey = $appKey !== '' ? $appKey : 'base64,'.base64_encode(random_bytes(32));

        $updates = [
            'APP_KEY' => $appKey,
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'APP_URL' => (string) $data['app_url'],
            'SESSION_SECURE_COOKIE' => strtolower((string) parse_url((string) $data['app_url'], PHP_URL_SCHEME)) === 'https' ? 'true' : 'false',
            'DB_CONNECTION' => 'mysql',
            'DB_URL' => '',
            'DB_HOST' => (string) $data['db_host'],
            'DB_PORT' => (string) $data['db_port'],
            'DB_DATABASE' => (string) $data['database'],
            'DB_USERNAME' => (string) $data['db_username'],
            'DB_PASSWORD' => (string) ($data['db_password'] ?? ''),
            'NEXTSID_DEFAULT_VILLAGE' => $slug,
        ];

        foreach ($updates as $key => $value) {
            $line = $key.'='.$this->quoteEnvironmentValue($value);
            $pattern = '/^'.preg_quote($key, '/').'\s*=.*$/m';

            if (preg_match($pattern, $contents) === 1) {
                $contents = preg_replace($pattern, $line, $contents) ?? $contents;
            } else {
                $contents = rtrim($contents, "\r\n").PHP_EOL.$line.PHP_EOL;
            }
        }

        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            throw new RuntimeException('Berkas .env gagal disimpan.');
        }

        $cachedConfig = base_path('bootstrap/cache/config.php');

        if (is_file($cachedConfig) && ! File::delete($cachedConfig)) {
            throw new RuntimeException('Cache konfigurasi tidak dapat diperbarui. Periksa izin folder bootstrap/cache.');
        }
    }

    private function quoteEnvironmentValue(string $value): string
    {
        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $domains
     */
    private function writeVillageConfiguration(array $data, array $domains): void
    {
        $directory = rtrim((string) config('villages.path', base_path('tenants')), DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR.(string) $data['slug'];
        File::ensureDirectoryExists($directory);

        $configuration = [
            'name' => (string) $data['name'],
            'database' => (string) $data['database'],
            'domains' => $domains,
            'district' => trim((string) ($data['district'] ?? '')),
            'regency' => trim((string) ($data['regency'] ?? '')),
        ];
        $contents = json_encode(
            array_filter($configuration, fn (mixed $value): bool => $value !== ''),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        ).PHP_EOL;
        $path = $directory.'/village.json';
        $temporaryPath = $path.'.'.Str::random(12).'.tmp';

        if (file_put_contents($temporaryPath, $contents, LOCK_EX) === false) {
            throw new RuntimeException('Konfigurasi tenant tidak dapat disimpan.');
        }

        if (! rename($temporaryPath, $path)) {
            File::delete($temporaryPath);

            throw new RuntimeException('Konfigurasi tenant gagal diaktifkan.');
        }
    }
}

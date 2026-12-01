<?php

namespace App\Http\Controllers;

use App\Services\TenantProvisioner;
use App\Support\VillageRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PDOException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class InstallerController extends Controller
{
    public function create(VillageRegistry $villages): Response
    {
        abort_if($villages->all() !== [], 404);

        if (! $this->hasBootstrapKey()) {
            return response(
                'Installer belum tersedia. Atur NEXTSID_INSTALLER_KEY minimal 32 karakter pada konfigurasi server sebelum membuka installer.',
                503,
                [
                    'Cache-Control' => 'no-store, private',
                    'Content-Type' => 'text/plain; charset=UTF-8',
                ],
            );
        }

        return response()
            ->view('installer.index', [
                'token' => $this->issueToken(),
                'errors' => collect(),
                'values' => [
                    'app_url' => config('app.url'),
                    'db_host' => '127.0.0.1',
                    'db_port' => '3306',
                    'domains' => '',
                ],
                'requirements' => $this->requirements(),
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request, VillageRegistry $villages, TenantProvisioner $provisioner): Response
    {
        abort_if($villages->all() !== [], 404);
        abort_unless($this->isValidBootstrapKey((string) $request->input('installer_access_key')), 403);
        abort_unless($this->isValidToken((string) $request->input('installer_token')), 419);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:63', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', 'not_in:install'],
            'database' => ['required', 'string', 'max:64', 'regex:/\A[a-zA-Z0-9_]+\z/'],
            'app_url' => ['required', 'url', 'max:255'],
            'domains' => ['nullable', 'string', 'max:2000'],
            'district' => ['nullable', 'string', 'max:150'],
            'regency' => ['nullable', 'string', 'max:150'],
            'db_host' => ['required', 'string', 'max:255'],
            'db_port' => ['required', 'integer', 'between:1,65535'],
            'db_username' => ['required', 'string', 'max:128'],
            'db_password' => ['nullable', 'string', 'max:255'],
            'create_database' => ['nullable', 'boolean'],
            'admin_name' => ['required', 'string', 'max:150'],
            'admin_email' => ['required', 'email', 'max:255'],
            'admin_password' => ['required', 'string', 'min:12', 'max:255', 'confirmed'],
            'platform_password' => ['required', 'string', 'min:12', 'max:255', 'confirmed'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            $appUrl = (string) $request->input('app_url', '');
            $host = parse_url($appUrl, PHP_URL_HOST);
            $scheme = parse_url($appUrl, PHP_URL_SCHEME);
            $path = parse_url($appUrl, PHP_URL_PATH);

            if (
                ! is_string($host)
                || ! in_array(strtolower((string) $scheme), ['http', 'https'], true)
                || ($path !== null && $path !== '' && $path !== '/')
                || ! $this->isValidDomain($host)
            ) {
                $validator->errors()->add('app_url', 'Gunakan URL dasar tanpa path, misalnya https://desa.example.id.');
            }

            foreach (['db_host', 'db_username', 'db_password'] as $field) {
                if (preg_match('/[\r\n]/', (string) $request->input($field)) === 1) {
                    $validator->errors()->add($field, 'Nilai koneksi tidak boleh berisi baris baru.');
                }
            }

            foreach ($this->parseDomains((string) $request->input('domains')) as $domain) {
                if (! $this->isValidDomain($domain)) {
                    $validator->errors()->add('domains', "Domain {$domain} tidak valid. Masukkan nama host tanpa skema atau path.");
                }
            }
        });

        if ($validator->fails()) {
            return $this->formWithErrors($validator->errors()->toArray(), $this->safeInputValues($request), 422);
        }

        $blockedRequirements = collect($this->requirements())
            ->filter(fn (array $requirement): bool => ! $requirement['passed']);

        if ($blockedRequirements->isNotEmpty()) {
            return $this->formWithErrors([
                'requirements' => $blockedRequirements
                    ->map(fn (array $requirement): string => $requirement['label'].' belum siap.')
                    ->all(),
            ], $this->safeInputValues($request), 422);
        }

        $data = $validator->validated();
        $domains = $this->parseDomains((string) ($data['domains'] ?? ''));
        $appHost = (string) parse_url((string) $data['app_url'], PHP_URL_HOST);
        $domains = array_values(array_unique($domains === [] ? [$appHost] : $domains));

        try {
            $provisioner->installFirstTenant($data, $domains);
        } catch (ValidationException $exception) {
            return $this->formWithErrors($exception->errors(), $this->safeInputValues($request), 422);
        } catch (PDOException $exception) {
            report($exception);

            return $this->formWithErrors([
                'database' => 'Koneksi database gagal. Periksa host, port, pengguna, kata sandi, dan hak akses database.',
            ], $this->safeInputValues($request), 422);
        } catch (RuntimeException $exception) {
            report($exception);

            return $this->formWithErrors([
                'database' => $exception->getMessage(),
            ], $this->safeInputValues($request), 422);
        }

        return response()
            ->view('installer.complete', [
                'villageName' => (string) $data['name'],
                'adminEmail' => (string) $data['admin_email'],
                'loginUrl' => rtrim((string) $data['app_url'], '/').'/admin/login',
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * @param  array<string, mixed>  $errors
     * @param  array<string, mixed>  $values
     */
    private function formWithErrors(array $errors, array $values, int $status): Response
    {
        return response()
            ->view('installer.index', [
                'token' => $this->issueToken(),
                'errors' => collect($errors)->flatten(),
                'values' => $values,
                'requirements' => $this->requirements(),
            ], $status)
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * @return array<string, mixed>
     */
    private function safeInputValues(Request $request): array
    {
        $values = $request->except([
            'installer_token',
            'installer_access_key',
            'db_password',
            'admin_password',
            'admin_password_confirmation',
            'platform_password',
            'platform_password_confirmation',
        ]);
        $values['create_database'] = $request->boolean('create_database') ? '1' : '0';

        return $values;
    }

    /**
     * @return list<array{label: string, passed: bool, message: string}>
     */
    private function requirements(): array
    {
        $environmentPath = base_path('.env');
        $manifestPath = public_path('build/manifest.json');
        $configCachePath = base_path('bootstrap/cache/config.php');
        $storageLinkPath = public_path('storage');
        $storageTargetPath = storage_path('app/public');
        $storageLinkReady = realpath($storageLinkPath) === realpath($storageTargetPath)
            || ((! file_exists($storageLinkPath) && ! is_link($storageLinkPath)) && is_writable(public_path()));
        $losslessWebpAvailable = extension_loaded('gd')
            && function_exists('imagewebp')
            && defined('IMG_WEBP_LOSSLESS');

        return [
            [
                'label' => 'PHP 8.4 atau lebih baru',
                'passed' => version_compare(PHP_VERSION, '8.4.0', '>='),
                'message' => PHP_VERSION,
            ],
            [
                'label' => 'GD dengan dukungan WebP lossless',
                'passed' => $losslessWebpAvailable,
                'message' => $losslessWebpAvailable ? 'Tersedia' : 'Aktifkan GD dengan dukungan WebP pada PHP',
            ],
            [
                'label' => 'Ekstensi PDO MySQL',
                'passed' => extension_loaded('pdo_mysql'),
                'message' => extension_loaded('pdo_mysql') ? 'Tersedia' : 'Belum tersedia',
            ],
            [
                'label' => 'Berkas konfigurasi dapat ditulis',
                'passed' => is_file($environmentPath) ? is_writable($environmentPath) : is_writable(base_path()),
                'message' => is_file($environmentPath) ? '.env' : 'Folder aplikasi',
            ],
            [
                'label' => 'Penyimpanan privat dapat ditulis',
                'passed' => is_writable(storage_path('app')),
                'message' => 'storage/app',
            ],
            [
                'label' => 'Cache konfigurasi dapat diperbarui',
                'passed' => ! is_file($configCachePath) || is_writable(dirname($configCachePath)),
                'message' => 'bootstrap/cache',
            ],
            [
                'label' => 'Tautan penyimpanan publik siap',
                'passed' => $storageLinkReady,
                'message' => $storageLinkReady ? 'Siap' : 'Periksa public/storage dan izin folder public',
            ],
            [
                'label' => 'Aset frontend hasil build tersedia',
                'passed' => is_file($manifestPath),
                'message' => is_file($manifestPath) ? 'Tersedia' : 'Unggah paket rilis yang sudah dibangun',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    private function parseDomains(string $value): array
    {
        $domains = preg_split('/[\r\n,]+/', $value) ?: [];

        return array_values(array_unique(array_filter(
            array_map(fn (string $domain): string => strtolower(rtrim(trim($domain), '.')), $domains),
            fn (string $domain): bool => $domain !== '',
        )));
    }

    private function isValidDomain(string $domain): bool
    {
        return $domain === 'localhost'
            || filter_var($domain, FILTER_VALIDATE_IP) !== false
            || filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }

    private function issueToken(): string
    {
        $key = $this->signingKey();
        $issuedAt = (string) time();
        $nonce = bin2hex(random_bytes(24));
        $signature = hash_hmac('sha256', $issuedAt.'.'.$nonce, $key);

        return $issuedAt.'.'.$nonce.'.'.$signature;
    }

    private function hasBootstrapKey(): bool
    {
        $key = config('installer.bootstrap_key');

        return is_string($key) && strlen($key) >= 32;
    }

    private function isValidBootstrapKey(string $provided): bool
    {
        $key = config('installer.bootstrap_key');

        return is_string($key)
            && strlen($key) >= 32
            && hash_equals($key, $provided);
    }

    private function isValidToken(string $token): bool
    {
        $parts = explode('.', $token);

        if (
            count($parts) !== 3
            || ! ctype_digit($parts[0])
            || preg_match('/\A[a-f0-9]{48}\z/', $parts[1]) !== 1
            || preg_match('/\A[a-f0-9]{64}\z/', $parts[2]) !== 1
            || abs(time() - (int) $parts[0]) > 1800
        ) {
            return false;
        }

        return hash_equals(
            hash_hmac('sha256', $parts[0].'.'.$parts[1], $this->signingKey()),
            $parts[2],
        );
    }

    private function signingKey(): string
    {
        $path = storage_path('app/private/installer.key');
        File::ensureDirectoryExists(dirname($path));

        if (! is_file($path)) {
            $handle = fopen($path, 'x');

            if ($handle !== false) {
                fwrite($handle, bin2hex(random_bytes(32)));
                fclose($handle);
            }
        }

        $key = is_file($path) ? file_get_contents($path) : false;

        if (! is_string($key) || preg_match('/\A[a-f0-9]{64}\z/', $key) !== 1) {
            abort(503, 'Penyimpanan privat tidak dapat menyiapkan token instalasi.');
        }

        return $key;
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PDO;

class InfoSystemController extends Controller
{
    public function index(Request $request): View
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdoDriverExtension = [
            'mysql' => 'pdo_mysql',
            'pgsql' => 'pdo_pgsql',
            'sqlite' => 'pdo_sqlite',
            'sqlsrv' => 'pdo_sqlsrv',
        ][$driver] ?? null;
        $requiredExtensions = [
            'ctype',
            'curl',
            'dom',
            'fileinfo',
            'filter',
            'gd',
            'hash',
            'mbstring',
            'openssl',
            'pcre',
            'pdo',
            'session',
            'tokenizer',
            'xml',
        ];

        if ($pdoDriverExtension !== null) {
            $requiredExtensions[] = $pdoDriverExtension;
        }

        return view('admin.system-info.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'system' => [
                'nextsid' => config('app.version'),
                'laravel' => Application::VERSION,
                'php' => PHP_VERSION,
                'environment' => app()->environment(),
                'debug' => config('app.debug') ? 'Aktif' : 'Nonaktif',
                'timezone' => config('app.timezone'),
                'database_driver' => $driver,
                'database_server' => $connection->getPdo()->getAttribute(PDO::ATTR_SERVER_VERSION),
                'memory_limit' => ini_get('memory_limit'),
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
            ],
            'extensions' => collect(array_unique($requiredExtensions))
                ->sort()
                ->map(fn (string $extension): array => [
                    'name' => $extension,
                    'available' => extension_loaded($extension),
                ])
                ->values(),
            'directories' => [
                'Penyimpanan aplikasi' => storage_path('app'),
                'Cache framework' => storage_path('framework/cache'),
                'Log aplikasi' => storage_path('logs'),
                'Cache bootstrap' => base_path('bootstrap/cache'),
            ],
        ]);
    }
}

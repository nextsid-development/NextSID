<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VillageDatabaseController
{
    public function index(Request $request): View
    {
        $driver = DB::connection()->getDriverName();
        $database = $driver === 'sqlite'
            ? (string) config('database.connections.sqlite.database', ':memory:')
            : (string) config('database.connections.mysql.database');

        $tableNames = $driver === 'sqlite'
            ? collect(DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"))
                ->map(fn ($table) => (string) $table->name)
                ->filter()
                ->sort()
                ->values()
            : collect(DB::select('SHOW TABLES'))
                ->map(fn ($table) => (string) (array_values((array) $table)[0] ?? ''))
                ->filter()
                ->sort()
                ->values();

        $counts = [];

        foreach ($tableNames as $tableName) {
            if (preg_match('/\A[a-zA-Z0-9_]+\z/', $tableName) !== 1) {
                continue;
            }

            $counts[$tableName] = (int) DB::table($tableName)->count();
        }

        return view('admin.database.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'database' => $database,
            'tableNames' => $tableNames,
            'counts' => $counts,
        ]);
    }

    public function backup(Request $request): StreamedResponse
    {
        $database = (string) config('database.connections.mysql.database');
        $host = (string) config('database.connections.mysql.host');
        $port = (string) config('database.connections.mysql.port', '3306');
        $username = (string) config('database.connections.mysql.username');
        $password = (string) config('database.connections.mysql.password');
        $dumpPath = $this->findMysqldump();

        abort_unless($dumpPath !== null, 503, 'Program mysqldump tidak ditemukan pada server NextSID.');

        $args = [
            $dumpPath,
            '--single-transaction',
            '--routines',
            '--triggers',
            '--host='.$host,
            '--port='.$port,
            '--user='.$username,
            '--password='.$password,
            $database,
        ];

        $stdoutFile = tempnam(sys_get_temp_dir(), 'nextsid-dump-');
        $stderrFile = tempnam(sys_get_temp_dir(), 'nextsid-dump-error-');
        abort_if($stdoutFile === false || $stderrFile === false, 503, 'Berkas sementara backup tidak dapat dibuat.');

        $process = proc_open($args, [
            0 => ['pipe', 'r'],
            1 => ['file', $stdoutFile, 'w'],
            2 => ['file', $stderrFile, 'w'],
        ], $pipes);

        abort_if(! is_resource($process), 503, 'Backup database tidak dapat dimulai.');

        fclose($pipes[0]);
        $exitCode = proc_close($process);
        $error = trim((string) file_get_contents($stderrFile));

        if ($exitCode !== 0) {
            @unlink($stdoutFile);
            @unlink($stderrFile);
            abort(503, 'Backup database gagal: '.trim($error));
        }

        $filename = 'backup-'.$database.'-'.now()->format('Y-m-d-His').'.sql';

        return response()->stream(function () use ($stdoutFile, $stderrFile): void {
            $stream = fopen($stdoutFile, 'rb');

            if (is_resource($stream)) {
                fpassthru($stream);
                fclose($stream);
            }

            @unlink($stdoutFile);
            @unlink($stderrFile);
        }, 200, [
            'Content-Type' => 'application/sql',
            'Content-Disposition' => (new ResponseHeaderBag)
                ->makeDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $filename)
                ->__toString(),
            'Cache-Control' => 'no-store',
        ]);
    }

    private function findMysqldump(): ?string
    {
        $configured = env('MYSQL_DUMP_PATH');

        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        $candidates = [
            'mysqldump',
            'D:\\laragon\\bin\\mysql\\mysql-8.4.11-winx64\\bin\\mysqldump.exe',
            'D:\\laragon\\bin\\mysql\\mysql-8.0.30-winx64\\bin\\mysqldump.exe',
            'C:\\laragon\\bin\\mysql\\mysql-8.0.30-winx64\\bin\\mysqldump.exe',
        ];

        foreach ($candidates as $candidate) {
            if ($candidate === 'mysqldump' || is_file($candidate)) {
                return $candidate;
            }
        }

        foreach (File::directories(base_path('../laragon/bin/mysql')) as $directory) {
            $candidate = $directory.'\\bin\\mysqldump.exe';

            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}

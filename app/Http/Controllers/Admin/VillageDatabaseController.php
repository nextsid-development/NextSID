<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;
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

        $privateDirectory = storage_path('app/private');
        File::ensureDirectoryExists($privateDirectory);
        $stdoutFile = null;
        $stderrFile = null;
        $credentialsFile = null;
        $completed = false;

        try {
            if (! is_writable($privateDirectory)) {
                throw new RuntimeException('Folder penyimpanan privat tidak dapat menyiapkan berkas backup.');
            }

            $credentialsFile = tempnam($privateDirectory, 'nextsid-mysql-client-');
            if ($credentialsFile === false) {
                throw new RuntimeException('Berkas kredensial sementara backup tidak dapat dibuat.');
            }

            $stdoutFile = tempnam($privateDirectory, 'nextsid-dump-');
            if ($stdoutFile === false) {
                throw new RuntimeException('Berkas output sementara backup tidak dapat dibuat.');
            }

            $stderrFile = tempnam($privateDirectory, 'nextsid-dump-error-');
            if ($stderrFile === false) {
                throw new RuntimeException('Berkas log sementara backup tidak dapat dibuat.');
            }

            foreach ([$credentialsFile, $stdoutFile, $stderrFile] as $temporaryFile) {
                if (realpath(dirname($temporaryFile)) !== realpath($privateDirectory)) {
                    $this->deletePrivateTemporaryFile($temporaryFile);

                    throw new RuntimeException('Berkas sementara backup tidak dibuat di penyimpanan privat.');
                }
            }

            $this->protectPrivateFile($credentialsFile);
            $this->protectPrivateFile($stdoutFile);
            $this->protectPrivateFile($stderrFile);

            $credentials = implode(PHP_EOL, [
                '[client]',
                'host='.$this->mysqlOptionValue($host),
                'port='.$this->mysqlOptionValue($port),
                'user='.$this->mysqlOptionValue($username),
                'password='.$this->mysqlOptionValue($password),
                '',
            ]);

            if (file_put_contents($credentialsFile, $credentials, LOCK_EX) === false) {
                throw new RuntimeException('Kredensial sementara backup tidak dapat disimpan.');
            }

            $process = proc_open([
                $dumpPath,
                '--defaults-extra-file='.$credentialsFile,
                '--single-transaction',
                '--routines',
                '--triggers',
                $database,
            ], [
                0 => ['pipe', 'r'],
                1 => ['file', $stdoutFile, 'w'],
                2 => ['file', $stderrFile, 'w'],
            ], $pipes);

            if (! is_resource($process)) {
                throw new RuntimeException('Backup database tidak dapat dimulai.');
            }

            fclose($pipes[0]);
            $exitCode = proc_close($process);
            $error = file_get_contents($stderrFile);

            if ($error === false) {
                throw new RuntimeException('Log sementara backup tidak dapat dibaca.');
            }

            if ($exitCode !== 0) {
                Log::error('Database backup process failed.', [
                    'database' => $database,
                    'exit_code' => $exitCode,
                    'stderr' => trim($error),
                ]);

                abort(503, 'Backup database gagal. Periksa log aplikasi untuk detail.');
            }

            if (! $this->deletePrivateTemporaryFile($credentialsFile)) {
                throw new RuntimeException('Kredensial sementara backup tidak dapat dihapus.');
            }
            $credentialsFile = null;

            if (! $this->deletePrivateTemporaryFile($stderrFile)) {
                throw new RuntimeException('Log sementara backup tidak dapat dihapus.');
            }
            $stderrFile = null;

            $filename = 'backup-'.$database.'-'.now()->format('Y-m-d-His').'.sql';

            $response = response()->stream(function () use ($stdoutFile): void {
                $stream = fopen($stdoutFile, 'rb');

                try {
                    if (! is_resource($stream)) {
                        throw new RuntimeException('Berkas backup sementara tidak dapat dibaca untuk diunduh.');
                    }

                    if (fpassthru($stream) === false) {
                        throw new RuntimeException('Berkas backup gagal dikirim ke pengguna.');
                    }
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                    if (! $this->deletePrivateTemporaryFile($stdoutFile)) {
                        throw new RuntimeException('Berkas backup sementara tidak dapat dibersihkan.');
                    }
                }
            }, 200, [
                'Content-Type' => 'application/sql',
                'Content-Disposition' => (new ResponseHeaderBag)
                    ->makeDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $filename)
                    ->__toString(),
                'Cache-Control' => 'no-store',
            ]);
            $completed = true;

            return $response;
        } finally {
            $this->deletePrivateTemporaryFile($credentialsFile);
            $this->deletePrivateTemporaryFile($stderrFile);

            if (! $completed) {
                $this->deletePrivateTemporaryFile($stdoutFile);
            }
        }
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

    private function mysqlOptionValue(string $value): string
    {
        if (preg_match('/[\r\n\x00]/', $value) === 1) {
            throw new RuntimeException('Nilai koneksi database tidak dapat dipakai untuk backup.');
        }

        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }

    private function protectPrivateFile(string $path): void
    {
        if (DIRECTORY_SEPARATOR !== '\\' && ! chmod($path, 0600)) {
            throw new RuntimeException('Hak akses berkas sementara backup tidak dapat dibatasi.');
        }
    }

    private function deletePrivateTemporaryFile(?string $path): bool
    {
        if ($path === null || ! is_file($path)) {
            return true;
        }

        if (! File::delete($path)) {
            Log::critical('Failed to remove a private database backup temporary file.', [
                'path' => $path,
            ]);

            return false;
        }

        return true;
    }
}

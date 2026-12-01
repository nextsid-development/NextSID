<?php

use App\Models\User;
use App\Services\DemoTenantSeeder;
use App\Support\VillageRegistry;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('villages:migrate', function (VillageRegistry $villages): int {
    $configuredVillages = $villages->all();

    if ($configuredVillages === []) {
        $this->error('No village configurations were found.');

        return 1;
    }

    $originalDatabase = config('database.connections.mysql.database');

    try {
        foreach ($configuredVillages as $village) {
            $this->components->info("Migrating {$village['name']} ({$village['database']})");
            Config::set('database.connections.mysql.database', $village['database']);
            DB::purge('mysql');

            $exitCode = Artisan::call('migrate', ['--database' => 'mysql', '--force' => true]);
            $this->output->write(Artisan::output());

            if ($exitCode !== 0) {
                return $exitCode;
            }
        }
    } finally {
        DB::purge('mysql');
        Config::set('database.connections.mysql.database', $originalDatabase);
    }

    return 0;
})->purpose('Run all pending migrations for each configured village database');

Artisan::command('village:admin {village}', function (string $village, VillageRegistry $villages): int {
    $villageConfig = $villages->findOrFail($village);
    $originalDefault = config('database.default');
    $originalDatabase = config('database.connections.mysql.database');

    try {
        Config::set('database.default', 'mysql');
        Config::set('database.connections.mysql.database', $villageConfig['database']);
        DB::purge('mysql');

        $name = trim((string) $this->ask('Nama admin'));
        $email = mb_strtolower(trim((string) $this->ask('Email admin')));
        $password = (string) $this->secret('Kata sandi admin (minimal 12 karakter)');
        $confirmation = (string) $this->secret('Ulangi kata sandi admin');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', 'string', 'min:12'],
            ]
        );

        if ($validator->fails() || $password !== $confirmation) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            if ($password !== $confirmation) {
                $this->error('Konfirmasi kata sandi tidak cocok.');
            }

            return 1;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('Email tersebut sudah terdaftar pada database desa ini.');

            return 1;
        }

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'is_admin' => true,
        ]);

        $this->info("Admin berhasil dibuat untuk {$villageConfig['name']}.");

        return 0;
    } finally {
        DB::purge('mysql');
        Config::set('database.connections.mysql.database', $originalDatabase);
        Config::set('database.default', $originalDefault);
    }
})->purpose('Create a village administrator without a default password');

Artisan::command('demo:seed', function (VillageRegistry $villages, DemoTenantSeeder $seeder): int {
    $village = $villages->find('demo');

    if (
        $village === null
        || $village['name'] !== 'Desa Demo'
        || ! str_ends_with($village['database'], '_demo')
    ) {
        $this->error('Perintah ini hanya untuk tenant bernama Desa Demo dengan slug demo dan database berakhiran _demo.');

        return 1;
    }

    $originalDefault = config('database.default');
    $originalDatabase = config('database.connections.mysql.database');

    try {
        Config::set('database.default', 'mysql');
        Config::set('database.connections.mysql.database', $village['database']);
        DB::purge('mysql');
        $seeder->seed($village);
    } finally {
        DB::purge('mysql');
        Config::set('database.connections.mysql.database', $originalDatabase);
        Config::set('database.default', $originalDefault);
    }

    $this->info('Data fiktif Desa Demo berhasil disiapkan.');
    $this->warn('Akun admin demo bersifat publik dan hanya boleh digunakan pada tenant demo.');

    return 0;
})->purpose('Seed fictional preview data into the isolated Desa Demo tenant');

Artisan::command('demo:migrate', function (VillageRegistry $villages): int {
    $village = $villages->find('demo');

    if (
        $village === null
        || $village['name'] !== 'Desa Demo'
        || ! str_ends_with($village['database'], '_demo')
    ) {
        $this->error('Perintah ini hanya untuk tenant bernama Desa Demo dengan slug demo dan database berakhiran _demo.');

        return 1;
    }

    $originalDefault = config('database.default');
    $originalDatabase = config('database.connections.mysql.database');

    try {
        Config::set('database.default', 'mysql');
        Config::set('database.connections.mysql.database', $village['database']);
        DB::purge('mysql');

        $exitCode = Artisan::call('migrate', ['--database' => 'mysql', '--force' => true]);
        $this->output->write(Artisan::output());

        return $exitCode;
    } finally {
        DB::purge('mysql');
        Config::set('database.connections.mysql.database', $originalDatabase);
        Config::set('database.default', $originalDefault);
    }
})->purpose('Run migrations only for the isolated Desa Demo database');

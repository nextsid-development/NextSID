<?php

namespace App\Services;

use App\Models\Family;
use App\Models\Region;
use App\Models\Resident;
use App\Models\User;
use App\Models\VillageIdentity;
use App\Models\VillageOfficial;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

class DemoTenantSeeder
{
    private const ADMIN_EMAIL = 'admin@admin.com';

    private const ADMIN_PASSWORD = 'nextsid1234';

    /**
     * @param  array{slug: string, name: string, database: string}  $village
     */
    public function seed(array $village): void
    {
        $database = $village['database'] ?? '';

        if (
            ($village['slug'] ?? null) !== 'demo'
            || ($village['name'] ?? null) !== 'Desa Demo'
            || ! is_string($database)
            || ! str_ends_with($database, '_demo')
            || config('database.connections.mysql.database') !== $database
        ) {
            throw new InvalidArgumentException('Data preview hanya boleh ditulis ke database tenant Desa Demo yang terisolasi.');
        }

        foreach (['users', 'regions', 'families', 'residents', 'village_identities', 'village_officials'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Tabel [{$table}] belum tersedia. Jalankan migrasi tenant terlebih dahulu.");
            }
        }

        $officialProfiles = [
            [
                'nik' => '9999999999990001',
                'position' => 'Kepala Desa',
                'avatar' => 'kepala-desa',
                'sort_order' => 1,
                'palette' => ['background' => '#dce9ef', 'skin' => '#b87552', 'hair' => '#252b33', 'shirt' => '#265b74', 'detail' => '#f2c9a5', 'style' => 'short-hair'],
            ],
            [
                'nik' => '9999999999990004',
                'position' => 'Sekretaris Desa',
                'avatar' => 'sekretaris-desa',
                'sort_order' => 2,
                'palette' => ['background' => '#e8e4f2', 'skin' => '#d69a72', 'hair' => '#352c32', 'shirt' => '#805d91', 'detail' => '#f1d8bf', 'style' => 'short-hair'],
            ],
            [
                'nik' => '9999999999990008',
                'position' => 'Kaur Keuangan',
                'avatar' => 'kaur-keuangan',
                'sort_order' => 3,
                'palette' => ['background' => '#f3e7d8', 'skin' => '#986345', 'hair' => '#302a28', 'shirt' => '#9a6848', 'detail' => '#f1d8bf', 'style' => 'headscarf'],
            ],
            [
                'nik' => '9999999999990011',
                'position' => 'Kaur Tata Usaha dan Umum',
                'avatar' => 'kaur-umum',
                'sort_order' => 4,
                'palette' => ['background' => '#e2eee2', 'skin' => '#986345', 'hair' => '#272b2c', 'shirt' => '#457451', 'detail' => '#d7e8d1', 'style' => 'short-hair'],
            ],
            [
                'nik' => '9999999999990016',
                'position' => 'Kasi Pemerintahan',
                'avatar' => 'kasi-pemerintahan',
                'sort_order' => 5,
                'palette' => ['background' => '#e8e8d8', 'skin' => '#c58a63', 'hair' => '#302a28', 'shirt' => '#526a46', 'detail' => '#f3d9bd', 'style' => 'short-hair'],
            ],
            [
                'nik' => '9999999999990021',
                'position' => 'Kasi Kesejahteraan',
                'avatar' => 'kasi-kesejahteraan',
                'sort_order' => 6,
                'palette' => ['background' => '#e7e1dc', 'skin' => '#8e5e43', 'hair' => '#28282d', 'shirt' => '#635b7b', 'detail' => '#efcfb3', 'style' => 'short-hair'],
            ],
        ];
        $avatarPaths = [];

        foreach ($officialProfiles as $profile) {
            $avatarPaths[$profile['nik']] = $this->storeAvatar($profile['avatar'], $profile['palette']);
        }

        DB::transaction(function () use ($avatarPaths, $officialProfiles): void {
            $admin = User::query()->updateOrCreate(
                ['email' => self::ADMIN_EMAIL],
                [
                    'name' => 'Administrator Demo',
                    'password' => self::ADMIN_PASSWORD,
                    'is_admin' => true,
                    'role' => 'administrator',
                    'is_active' => true,
                ],
            );

            $dusun = Region::query()->updateOrCreate(
                ['name' => 'Dusun Bunga', 'type' => 'dusun', 'parent_id' => null],
                [],
            );
            $rw = Region::query()->updateOrCreate(
                ['name' => 'RW 001', 'type' => 'rw', 'parent_id' => $dusun->id],
                [],
            );
            $rtRegions = [];

            foreach (range(1, 6) as $number) {
                $rt = str_pad((string) $number, 3, '0', STR_PAD_LEFT);
                $rtRegions[$rt] = Region::query()->updateOrCreate(
                    ['name' => "RT {$rt}", 'type' => 'rt', 'parent_id' => $rw->id],
                    [],
                );
            }

            $families = [
                [
                    'kk_number' => '8888888888880001',
                    'rt' => '001',
                    'address' => 'Jl. Melati No. 01, Dusun Bunga, RT 001/RW 001, Desa Demo, Kecamatan Kuningan, Kabupaten Kuningan, Jawa Barat',
                    'residents' => [
                        ['nik' => '9999999999990001', 'name' => 'Budi Santoso', 'gender' => 'L', 'birth_date' => '1985-04-12', 'family_relationship' => 'kepala_keluarga'],
                        ['nik' => '9999999999990002', 'name' => 'Sari Wulandari', 'gender' => 'P', 'birth_date' => '1987-08-03', 'family_relationship' => 'istri'],
                        ['nik' => '9999999999990003', 'name' => 'Naya Santoso', 'gender' => 'P', 'birth_date' => '2011-07-14', 'family_relationship' => 'anak'],
                        ['nik' => '9999999999990004', 'name' => 'Tegar Santoso', 'gender' => 'L', 'birth_date' => '1988-01-19', 'family_relationship' => 'lainnya'],
                        ['nik' => '9999999999990005', 'name' => 'Raka Santoso', 'gender' => 'L', 'birth_date' => '2014-12-19', 'family_relationship' => 'anak'],
                    ],
                ],
                [
                    'kk_number' => '8888888888880002',
                    'rt' => '002',
                    'address' => 'Jl. Kenanga No. 02, Dusun Bunga, RT 002/RW 001, Desa Demo, Kecamatan Kuningan, Kabupaten Kuningan, Jawa Barat',
                    'residents' => [
                        ['nik' => '9999999999990006', 'name' => 'Andi Pratama', 'gender' => 'L', 'birth_date' => '1990-02-05', 'family_relationship' => 'kepala_keluarga'],
                        ['nik' => '9999999999990007', 'name' => 'Maya Puspita', 'gender' => 'P', 'birth_date' => '1992-06-08', 'family_relationship' => 'istri'],
                        ['nik' => '9999999999990008', 'name' => 'Salimah Pratama', 'gender' => 'P', 'birth_date' => '1965-09-10', 'family_relationship' => 'orang_tua'],
                        ['nik' => '9999999999990009', 'name' => 'Rafi Pratama', 'gender' => 'L', 'birth_date' => '2013-01-21', 'family_relationship' => 'anak'],
                        ['nik' => '9999999999990010', 'name' => 'Aulia Pratama', 'gender' => 'P', 'birth_date' => '2017-11-02', 'family_relationship' => 'anak'],
                    ],
                ],
                [
                    'kk_number' => '8888888888880003',
                    'rt' => '003',
                    'address' => 'Jl. Anggrek No. 03, Dusun Bunga, RT 003/RW 001, Desa Demo, Kecamatan Kuningan, Kabupaten Kuningan, Jawa Barat',
                    'residents' => [
                        ['nik' => '9999999999990011', 'name' => 'Dimas Wijaya', 'gender' => 'L', 'birth_date' => '1982-09-10', 'family_relationship' => 'kepala_keluarga'],
                        ['nik' => '9999999999990012', 'name' => 'Ratna Wijaya', 'gender' => 'P', 'birth_date' => '1985-03-16', 'family_relationship' => 'istri'],
                        ['nik' => '9999999999990013', 'name' => 'Putri Wijaya', 'gender' => 'P', 'birth_date' => '2009-04-28', 'family_relationship' => 'anak'],
                        ['nik' => '9999999999990014', 'name' => 'Fajar Wijaya', 'gender' => 'L', 'birth_date' => '2012-06-30', 'family_relationship' => 'anak'],
                        ['nik' => '9999999999990015', 'name' => 'Karta Wijaya', 'gender' => 'L', 'birth_date' => '1959-12-01', 'family_relationship' => 'orang_tua'],
                    ],
                ],
                [
                    'kk_number' => '8888888888880004',
                    'rt' => '004',
                    'address' => 'Jl. Cempaka No. 04, Dusun Bunga, RT 004/RW 001, Desa Demo, Kecamatan Kuningan, Kabupaten Kuningan, Jawa Barat',
                    'residents' => [
                        ['nik' => '9999999999990016', 'name' => 'Rizky Hidayat', 'gender' => 'L', 'birth_date' => '1988-03-11', 'family_relationship' => 'kepala_keluarga'],
                        ['nik' => '9999999999990017', 'name' => 'Nur Aisyah', 'gender' => 'P', 'birth_date' => '1990-01-14', 'family_relationship' => 'istri'],
                        ['nik' => '9999999999990018', 'name' => 'Farhan Hidayat', 'gender' => 'L', 'birth_date' => '2014-08-05', 'family_relationship' => 'anak'],
                        ['nik' => '9999999999990019', 'name' => 'Zahra Hidayat', 'gender' => 'P', 'birth_date' => '2018-03-27', 'family_relationship' => 'anak'],
                        ['nik' => '9999999999990020', 'name' => 'Marni Hidayat', 'gender' => 'P', 'birth_date' => '1962-07-08', 'family_relationship' => 'orang_tua'],
                    ],
                ],
                [
                    'kk_number' => '8888888888880005',
                    'rt' => '005',
                    'address' => 'Jl. Flamboyan No. 05, Dusun Bunga, RT 005/RW 001, Desa Demo, Kecamatan Kuningan, Kabupaten Kuningan, Jawa Barat',
                    'residents' => [
                        ['nik' => '9999999999990021', 'name' => 'Ahmad Fauzi', 'gender' => 'L', 'birth_date' => '1979-07-22', 'family_relationship' => 'kepala_keluarga'],
                        ['nik' => '9999999999990022', 'name' => 'Fitri Handayani', 'gender' => 'P', 'birth_date' => '1981-10-12', 'family_relationship' => 'istri'],
                        ['nik' => '9999999999990023', 'name' => 'Rizal Fauzi', 'gender' => 'L', 'birth_date' => '2005-09-21', 'family_relationship' => 'anak'],
                        ['nik' => '9999999999990024', 'name' => 'Laila Fauzi', 'gender' => 'P', 'birth_date' => '2008-02-14', 'family_relationship' => 'anak'],
                        ['nik' => '9999999999990025', 'name' => 'Salmah Fauzi', 'gender' => 'P', 'birth_date' => '1955-04-30', 'family_relationship' => 'orang_tua'],
                    ],
                ],
                [
                    'kk_number' => '8888888888880006',
                    'rt' => '006',
                    'address' => 'Jl. Dahlia No. 06, Dusun Bunga, RT 006/RW 001, Desa Demo, Kecamatan Kuningan, Kabupaten Kuningan, Jawa Barat',
                    'residents' => [
                        ['nik' => '9999999999990026', 'name' => 'Taufik Ramadhan', 'gender' => 'L', 'birth_date' => '1993-11-02', 'family_relationship' => 'kepala_keluarga'],
                        ['nik' => '9999999999990027', 'name' => 'Dewi Kartika', 'gender' => 'P', 'birth_date' => '1995-05-17', 'family_relationship' => 'istri'],
                        ['nik' => '9999999999990028', 'name' => 'Sinta Ramadhan', 'gender' => 'P', 'birth_date' => '2019-01-01', 'family_relationship' => 'anak'],
                        ['nik' => '9999999999990029', 'name' => 'Aditya Ramadhan', 'gender' => 'L', 'birth_date' => '2021-08-16', 'family_relationship' => 'anak'],
                        ['nik' => '9999999999990030', 'name' => 'Hendra Ramadhan', 'gender' => 'L', 'birth_date' => '1964-11-23', 'family_relationship' => 'orang_tua'],
                    ],
                ],
            ];

            $residentsByNik = [];

            foreach ($families as $familyData) {
                $regionId = $rtRegions[$familyData['rt']]->id;
                $family = Family::query()->updateOrCreate(
                    ['kk_number' => $familyData['kk_number']],
                    [
                        'address' => $familyData['address'],
                        'region_id' => $regionId,
                    ],
                );

                foreach ($familyData['residents'] as $residentData) {
                    $resident = Resident::query()->updateOrCreate(
                        ['nik' => $residentData['nik']],
                        [
                            ...$residentData,
                            'kk_number' => $family->kk_number,
                            'family_id' => $family->id,
                            'family_relationship' => $residentData['family_relationship'],
                            'address' => $family->address,
                            'dusun' => 'Dusun Bunga',
                            'rt' => $familyData['rt'],
                            'rw' => '001',
                            'status' => 'active',
                            'region_id' => $regionId,
                        ],
                    );
                    $residentsByNik[$resident->nik] = $resident;
                }
            }

            foreach ($officialProfiles as $officialData) {
                $resident = $residentsByNik[$officialData['nik']];
                VillageOfficial::query()->updateOrCreate(
                    ['resident_id' => $resident->id],
                    [
                        'position' => $officialData['position'],
                        'name' => $resident->name,
                        'nik' => $resident->nik,
                        'photo_path' => $avatarPaths[$officialData['nik']],
                        'sort_order' => $officialData['sort_order'],
                        'is_active' => true,
                    ],
                );
            }

            VillageIdentity::query()->updateOrCreate(
                ['id' => 1],
                [
                    'village_name' => 'Desa Demo',
                    'administrative_term' => 'Desa',
                    'subdivision_term' => 'Dusun',
                    'head_name' => 'Budi Santoso',
                    'office_address' => 'Jl. Melati No. 01, Dusun Bunga, Desa Demo, Kecamatan Kuningan, Kabupaten Kuningan, Jawa Barat',
                    'website' => 'https://demo-nextsid.syah.my.id',
                    'district_name' => 'Kuningan',
                    'regency_name' => 'Kabupaten Kuningan',
                    'province_name' => 'Jawa Barat',
                    'logo_path' => null,
                    'ecology_land_type' => 'Dataran fiktif untuk keperluan demonstrasi.',
                    'local_wisdom' => 'Informasi adat dan kearifan lokal contoh.',
                    'updated_by' => $admin->id,
                ],
            );
        });
    }

    /**
     * @param  array{background: string, skin: string, hair: string, shirt: string, detail: string, style: string}  $palette
     */
    private function storeAvatar(string $name, array $palette): string
    {
        if (! extension_loaded('gd') || ! function_exists('imagewebp') || ! defined('IMG_WEBP_LOSSLESS')) {
            throw new RuntimeException('GD dengan dukungan WebP diperlukan untuk membuat avatar demo.');
        }

        $image = imagecreatetruecolor(512, 512);

        if ($image === false) {
            throw new RuntimeException('Kanvas avatar demo tidak dapat dibuat.');
        }

        imageantialias($image, true);
        $background = $this->color($image, $palette['background']);
        $skin = $this->color($image, $palette['skin']);
        $hair = $this->color($image, $palette['hair']);
        $shirt = $this->color($image, $palette['shirt']);
        $detail = $this->color($image, $palette['detail']);
        $ink = $this->color($image, '#302d32');
        $white = $this->color($image, '#fffaf3');

        imagefill($image, 0, 0, $background);
        imagefilledellipse($image, 256, 256, 472, 472, $white);
        imagefilledellipse($image, 256, 488, 372, 252, $shirt);
        imagefilledrectangle($image, 220, 309, 292, 386, $skin);
        imagefilledpolygon($image, [198, 375, 256, 416, 314, 375, 338, 512, 174, 512], $detail);

        if ($palette['style'] === 'headscarf') {
            $scarf = $this->color($image, $palette['shirt']);
            imagefilledellipse($image, 256, 250, 244, 282, $scarf);
            imagefilledpolygon($image, [162, 256, 211, 331, 190, 445, 139, 395], $scarf);
            imagefilledpolygon($image, [350, 256, 301, 331, 322, 445, 373, 395], $scarf);
            imagefilledellipse($image, 256, 231, 154, 190, $skin);
            imagefilledarc($image, 256, 178, 160, 92, 180, 360, $scarf, IMG_ARC_PIE);
        } else {
            imagefilledellipse($image, 256, 205, 196, 215, $hair);
            imagefilledellipse($image, 256, 232, 158, 194, $skin);
            imagefilledarc($image, 256, 169, 170, 100, 180, 360, $hair, IMG_ARC_PIE);
        }

        $this->drawFace($image, $ink, $white, $palette['style'] === 'headscarf');

        ob_start();
        $encoded = imagewebp($image, null, IMG_WEBP_LOSSLESS);
        $contents = ob_get_clean();
        imagedestroy($image);

        if (! $encoded || ! is_string($contents) || $contents === '') {
            throw new RuntimeException("Avatar demo [{$name}] gagal dikodekan sebagai WebP.");
        }

        $path = "villages/demo/officials/{$name}.webp";

        if (! Storage::disk('public')->put($path, $contents)) {
            throw new RuntimeException("Avatar demo [{$name}] gagal disimpan.");
        }

        return $path;
    }

    private function drawFace(\GdImage $image, int $ink, int $white, bool $headscarf): void
    {
        imagefilledellipse($image, 220, 228, 15, 10, $ink);
        imagefilledellipse($image, 292, 228, 15, 10, $ink);
        imagefilledellipse($image, 218, 226, 4, 4, $white);
        imagefilledellipse($image, 290, 226, 4, 4, $white);
        imageline($image, 210, 210, 230, 207, $ink);
        imageline($image, 282, 207, 302, 210, $ink);
        imageline($image, 256, 238, 250, 258, $ink);
        imagearc($image, 256, 266, 42, 25, 12, 168, $ink);

        if ($headscarf) {
            imagefilledellipse($image, 198, 267, 13, 8, $this->color($image, '#c77469'));
            imagefilledellipse($image, 314, 267, 13, 8, $this->color($image, '#c77469'));
        }
    }

    private function color(\GdImage $image, string $hex): int
    {
        return imagecolorallocate(
            $image,
            hexdec(substr($hex, 1, 2)),
            hexdec(substr($hex, 3, 2)),
            hexdec(substr($hex, 5, 2)),
        );
    }
}

<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\Region;
use App\Models\Resident;
use App\Models\User;
use App\Services\OpenSidResidentSpreadsheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class ResidentSpreadsheetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'session.driver' => 'database',
            'session.connection' => 'sqlite',
        ]);
    }

    public function test_admin_can_import_opensid_data_and_keep_unsupported_columns(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->loginAs($admin->email);
        $this->get('/admin/penduduk/impor')
            ->assertOk()
            ->assertSee('Berkas Excel OpenSID')
            ->assertSee('Data Penduduk');

        $file = $this->workbook([
            'alamat' => 'Jalan Desa',
            'dusun' => 'Sukamaju',
            'rw' => '002',
            'rt' => '003',
            'nama' => 'Siti Aminah',
            'no_kk' => '3201010101010001',
            'nik' => '3201010101010002',
            'sex' => 'P',
            'tanggallahir' => '1990-04-15',
            'kk_level' => '1',
            'tempatlahir' => 'Karawang',
            'agama_id' => '1',
            'status_dasar' => '3',
        ]);

        $this->from('/admin/penduduk/impor')
            ->post('/admin/penduduk/impor', ['file' => $file])
            ->assertRedirect('/admin/penduduk');

        $resident = Resident::query()->with('family')->firstOrFail();
        $this->assertSame('Siti Aminah', $resident->name);
        $this->assertSame('P', $resident->gender);
        $this->assertSame('inactive', $resident->status);
        $this->assertSame('Karawang', $resident->opensid_data['tempatlahir']);
        $this->assertSame('1', $resident->opensid_data['agama_id']);
        $this->assertSame('3201010101010001', $resident->family?->kk_number);
        $this->assertSame('rt', $resident->family?->region?->type);
        $this->assertSame($resident->family?->region_id, $resident->region_id);
        $this->assertDatabaseHas('regions', ['name' => 'Sukamaju', 'type' => 'dusun']);
    }

    public function test_import_reuses_existing_dusun_without_case_sensitive_duplicates(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $dusun = Region::create(['name' => 'Pasawahan', 'type' => 'dusun']);
        $this->loginAs($admin->email);

        $this->post('/admin/penduduk/impor', [
            'file' => $this->workbook([
                'alamat' => 'Jalan Desa',
                'dusun' => 'PASAWAHAN',
                'rw' => '001',
                'rt' => '0001',
                'nama' => 'Siti Aminah',
                'no_kk' => '3201010101010001',
                'nik' => '3201010101010002',
                'sex' => 'P',
            ]),
        ])->assertRedirect('/admin/penduduk');

        $this->assertDatabaseCount('regions', 3);
        $resident = Resident::query()->firstOrFail();
        $rt = Region::query()->where('type', 'rt')->firstOrFail();
        $this->assertSame($dusun->id, $rt->parent?->parent?->id);
        $this->assertSame($rt->id, $resident->region_id);
        $this->assertSame('Pasawahan', $resident->dusun);
    }

    public function test_invalid_row_rolls_back_the_whole_import(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->loginAs($admin->email);
        $valid = [
            'alamat' => 'Jalan Desa',
            'dusun' => 'Sukamaju',
            'rw' => '002',
            'rt' => '003',
            'nama' => 'Siti Aminah',
            'no_kk' => '3201010101010001',
            'nik' => '3201010101010002',
            'sex' => 'P',
        ];
        $invalid = $valid;
        $invalid['rw'] = '01';

        $this->from('/admin/penduduk/impor')
            ->post('/admin/penduduk/impor', [
                'file' => $this->workbook([$valid, $invalid]),
            ])
            ->assertRedirect('/admin/penduduk/impor');

        $this->assertDatabaseCount('residents', 0);
        $this->assertDatabaseCount('families', 0);
        $this->assertDatabaseCount('regions', 0);
    }

    public function test_empty_cells_do_not_erase_existing_family_or_resident_data(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $dusun = Region::create(['name' => 'Sukamaju', 'type' => 'dusun']);
        $rw = Region::create(['name' => '002', 'type' => 'rw', 'parent_id' => $dusun->id]);
        $rt = Region::create(['name' => '003', 'type' => 'rt', 'parent_id' => $rw->id]);
        $family = Family::create([
            'kk_number' => '3201010101010001',
            'address' => 'Jalan Desa',
            'region_id' => $rt->id,
        ]);
        $resident = Resident::create([
            'nik' => '3201010101010002',
            'kk_number' => $family->kk_number,
            'name' => 'Nama Lama',
            'gender' => 'P',
            'birth_date' => '1990-04-15',
            'address' => 'Alamat Lama',
            'dusun' => 'Sukamaju',
            'rw' => '002',
            'rt' => '003',
            'status' => 'inactive',
            'family_id' => $family->id,
            'family_relationship' => 'suami',
            'opensid_data' => ['agama_id' => '2'],
        ]);
        $this->loginAs($admin->email);

        $this->post('/admin/penduduk/impor', [
            'file' => $this->workbook([
                'nik' => $resident->nik,
                'nama' => 'Nama Baru',
                'sex' => 'P',
            ]),
        ])->assertRedirect('/admin/penduduk');

        $resident->refresh();
        $this->assertSame('Nama Baru', $resident->name);
        $this->assertSame('1990-04-15', $resident->birth_date?->format('Y-m-d'));
        $this->assertSame('Alamat Lama', $resident->address);
        $this->assertSame('inactive', $resident->status);
        $this->assertSame($family->id, $resident->family_id);
        $this->assertSame('suami', $resident->family_relationship);
        $this->assertSame('2', $resident->opensid_data['agama_id']);
    }

    public function test_export_is_an_opensid_workbook_with_matching_headers_and_sheet_name(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $dusun = Region::create(['name' => 'Sukamaju', 'type' => 'dusun']);
        $rw = Region::create(['name' => '002', 'type' => 'rw', 'parent_id' => $dusun->id]);
        $rt = Region::create(['name' => '003', 'type' => 'rt', 'parent_id' => $rw->id]);
        $family = Family::create([
            'kk_number' => '3201010101010001',
            'address' => 'Jalan Desa',
            'region_id' => $rt->id,
        ]);
        Resident::create([
            'nik' => '3201010101010002',
            'kk_number' => $family->kk_number,
            'name' => 'Siti Aminah',
            'gender' => 'P',
            'birth_date' => '1990-04-15',
            'dusun' => 'Dusun Lama',
            'rw' => '099',
            'rt' => '099',
            'family_id' => $family->id,
            'family_relationship' => 'lainnya',
            'opensid_data' => ['kk_level' => '5', 'tempatlahir' => 'Karawang'],
        ]);
        $otherRt = Region::create(['name' => '004', 'type' => 'rt', 'parent_id' => $rw->id]);
        Resident::create([
            'nik' => '3201010101010003',
            'kk_number' => $family->kk_number,
            'name' => 'Zulkifli',
            'gender' => 'L',
            'birth_date' => '1988-03-12',
            'address' => 'Alamat perorangan',
            'dusun' => 'Nama lama',
            'rw' => '099',
            'rt' => '099',
            'family_id' => $family->id,
            'region_id' => $otherRt->id,
        ]);
        $this->loginAs($admin->email);

        $response = $this->get('/admin/penduduk/ekspor');
        $response->assertDownload('penduduk.xlsx');
        $path = $response->baseResponse->getFile()->getPathname();
        $reader = null;

        try {
            $reader = new Reader;
            $reader->open($path);
            $sheets = $reader->getSheetIterator();
            $sheet = $sheets->current();
            $this->assertSame('Data Penduduk', $sheet->getName());

            $rows = iterator_to_array($sheet->getRowIterator(), false);
            $headers = array_map(fn ($cell) => $cell->getValue(), $rows[0]->getCells());
            $this->assertSame(OpenSidResidentSpreadsheet::COLUMNS, $headers);

            $values = array_map(fn ($cell) => $cell->getValue(), $rows[1]->getCells());
            $this->assertSame('Siti Aminah', $values[array_search('nama', $headers, true)]);
            $this->assertSame('3201010101010002', $values[array_search('nik', $headers, true)]);
            $this->assertSame('5', (string) $values[array_search('kk_level', $headers, true)]);
            $this->assertSame('Karawang', $values[array_search('tempatlahir', $headers, true)]);
            $this->assertSame('Jalan Desa', $values[array_search('alamat', $headers, true)]);
            $this->assertSame('Sukamaju', $values[array_search('dusun', $headers, true)]);
            $this->assertSame('002', $values[array_search('rw', $headers, true)]);
            $this->assertSame('003', $values[array_search('rt', $headers, true)]);

            $otherResidentValues = array_map(fn ($cell) => $cell->getValue(), $rows[2]->getCells());
            $this->assertSame('Zulkifli', $otherResidentValues[array_search('nama', $headers, true)]);
            $this->assertSame('Sukamaju', $otherResidentValues[array_search('dusun', $headers, true)]);
            $this->assertSame('002', $otherResidentValues[array_search('rw', $headers, true)]);
            $this->assertSame('004', $otherResidentValues[array_search('rt', $headers, true)]);
            $this->assertSame('Jalan Desa', $otherResidentValues[array_search('alamat', $headers, true)]);
        } finally {
            $reader?->close();
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    /**
     * @param  array<string, string>|list<array<string, string>>  $records
     */
    private function workbook(array $records): UploadedFile
    {
        if (! array_is_list($records)) {
            $records = [$records];
        }

        $path = tempnam(sys_get_temp_dir(), 'nextsid-opensid-');
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName('Data Penduduk');
        $writer->addRow(Row::fromValues(OpenSidResidentSpreadsheet::COLUMNS));

        foreach ($records as $record) {
            $values = array_fill_keys(OpenSidResidentSpreadsheet::COLUMNS, '');
            foreach ($record as $column => $value) {
                $values[$column] = $value;
            }
            $writer->addRow(Row::fromValues(array_values($values)));
        }

        $writer->close();
        $file = UploadedFile::fake()->createWithContent('penduduk.xlsx', file_get_contents($path));
        unlink($path);

        return $file;
    }

    private function loginAs(string $email): void
    {
        $response = $this->postWithCaptcha('/admin/login', [
            'email' => $email,
            'password' => 'password',
        ])->assertRedirect('/admin');
        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie): bool => $cookie->getName() === 'nextsid-desa-contoh-session');

        $this->assertNotNull($sessionCookie);
        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->disableCookieEncryption();
    }
}

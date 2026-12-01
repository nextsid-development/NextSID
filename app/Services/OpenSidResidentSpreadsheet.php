<?php

namespace App\Services;

use App\Models\Family;
use App\Models\Region;
use App\Models\Resident;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Exception\OpenSpoutException;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class OpenSidResidentSpreadsheet
{
    public const COLUMNS = [
        'alamat',
        'dusun',
        'rw',
        'rt',
        'nama',
        'no_kk',
        'nik',
        'sex',
        'tempatlahir',
        'tanggallahir',
        'agama_id',
        'pendidikan_kk_id',
        'pendidikan_sedang_id',
        'pekerjaan_id',
        'status_kawin',
        'kk_level',
        'warganegara_id',
        'ayah_nik',
        'nama_ayah',
        'ibu_nik',
        'nama_ibu',
        'golongan_darah_id',
        'akta_lahir',
        'dokumen_pasport',
        'tanggal_akhir_paspor',
        'dokumen_kitas',
        'akta_perkawinan',
        'tanggalperkawinan',
        'akta_perceraian',
        'tanggalperceraian',
        'cacat_id',
        'cara_kb_id',
        'hamil',
        'ktp_el',
        'status_rekam',
        'alamat_sekarang',
        'status_dasar',
        'suku',
        'tag_id_card',
        'id_asuransi',
        'no_asuransi',
        'lat',
        'lng',
        'ket',
    ];

    private const CORE_COLUMNS = [
        'alamat',
        'dusun',
        'rw',
        'rt',
        'nama',
        'no_kk',
        'nik',
        'sex',
        'tanggallahir',
    ];

    public function import(UploadedFile $file): int
    {
        $reader = new XlsxReader;

        try {
            $reader->open($file->getRealPath());

            return DB::transaction(function () use ($reader): int {
                $sheetFound = false;
                $imported = 0;
                $errors = [];
                $seenNiks = [];

                foreach ($reader->getSheetIterator() as $sheet) {
                    if ($sheet->getName() !== 'Data Penduduk') {
                        continue;
                    }

                    $sheetFound = true;
                    $headers = null;
                    $rowNumber = 0;

                    foreach ($sheet->getRowIterator() as $row) {
                        $rowNumber++;
                        $cells = array_map(
                            fn ($cell) => $cell->getValue(),
                            $row->getCells()
                        );

                        if ($headers === null) {
                            $headers = $this->validatedHeaders($cells);

                            continue;
                        }

                        if (isset($cells[1]) && trim((string) $cells[1]) === '###') {
                            break;
                        }

                        if (collect($cells)->every(fn ($value) => $value === null || $value === '')) {
                            continue;
                        }

                        $source = $this->rowData($headers, $cells, $rowNumber, $errors);
                        if ($source === null) {
                            continue;
                        }

                        $residentData = $this->validatedResidentData($source, $rowNumber, $errors);
                        if ($residentData === null) {
                            continue;
                        }

                        $nik = $residentData['nik'];
                        if (isset($seenNiks[$nik])) {
                            $errors[] = "Baris {$rowNumber}: NIK {$nik} duplikat di dalam berkas (baris {$seenNiks[$nik]}).";

                            continue;
                        }
                        $seenNiks[$nik] = $rowNumber;

                        $resident = Resident::query()->with('family')->where('nik', $nik)->first();
                        $dusun = $residentData['dusun'] ?? $resident?->dusun;
                        $rw = $residentData['rw'] ?? $resident?->rw;
                        $rt = $residentData['rt'] ?? $resident?->rt;
                        $address = $residentData['address'] ?? $resident?->address;
                        $birthDate = $residentData['birth_date'] ?? $resident?->birth_date;
                        $kkNumber = $residentData['kk_number'] !== ''
                            ? $residentData['kk_number']
                            : ($resident?->family?->kk_number ?? $resident?->kk_number);
                        $region = $this->findOrCreateRegion($dusun, $rw, $rt);
                        if ($region !== null) {
                            $dusun = $region->parent?->parent?->name ?? $dusun;
                            $rw = $region->parent?->name ?? $rw;
                            $rt = $region->name;
                        }
                        $family = $this->findOrCreateFamily(
                            $kkNumber,
                            $address,
                            $region
                        );

                        $relationship = $family === null
                            ? null
                            : ($residentData['family_relationship']
                                ?? ($resident?->family_id === $family->getKey() ? $resident->family_relationship : null));

                        if (
                            $relationship === 'kepala_keluarga'
                            && $family?->residents()
                                ->where('family_relationship', 'kepala_keluarga')
                                ->where('nik', '<>', $nik)
                                ->exists()
                        ) {
                            $errors[] = "Baris {$rowNumber}: keluarga {$family->kk_number} sudah memiliki kepala keluarga lain.";

                            continue;
                        }

                        $resident ??= new Resident(['nik' => $nik]);
                        $resident->fill([
                            'kk_number' => $family?->kk_number ?? $kkNumber,
                            'name' => $residentData['name'],
                            'gender' => $residentData['gender'],
                            'birth_date' => $birthDate,
                            'address' => $address,
                            'dusun' => $dusun,
                            'rt' => $rt,
                            'rw' => $rw,
                            'status' => $residentData['status'] ?? $resident->status ?? 'active',
                            'family_id' => $family?->getKey(),
                            'region_id' => $region?->getKey() ?? $resident->region_id ?? $family?->region_id,
                            'family_relationship' => $relationship,
                            'opensid_data' => array_merge(
                                $resident->opensid_data ?? [],
                                $residentData['opensid_data']
                            ),
                        ]);
                        $resident->save();
                        $imported++;
                    }

                    if ($headers === null) {
                        throw ValidationException::withMessages([
                            'import' => 'Lembar Data Penduduk tidak memiliki baris judul kolom.',
                        ]);
                    }

                    break;
                }

                if (! $sheetFound) {
                    throw ValidationException::withMessages([
                        'import' => 'Berkas tidak memiliki lembar bernama Data Penduduk seperti format OpenSID.',
                    ]);
                }

                if ($errors !== []) {
                    $shownErrors = array_slice($errors, 0, 10);
                    $remaining = count($errors) - count($shownErrors);
                    $message = 'Impor dibatalkan; tidak ada perubahan yang disimpan. '.implode(' ', $shownErrors);

                    if ($remaining > 0) {
                        $message .= " Dan {$remaining} kesalahan lainnya.";
                    }

                    throw ValidationException::withMessages(['import' => $message]);
                }

                if ($imported === 0) {
                    throw ValidationException::withMessages([
                        'import' => 'Berkas tidak berisi baris data penduduk untuk diimpor.',
                    ]);
                }

                return $imported;
            });
        } catch (OpenSpoutException $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'import' => 'Berkas Excel tidak dapat dibaca. Pastikan berkas XLSX atau XLSM tidak rusak.',
            ]);
        } finally {
            $reader->close();
        }
    }

    public function writeExport(string $path): void
    {
        $writer = new XlsxWriter;
        $writer->openToFile($path);

        try {
            $writer->getCurrentSheet()->setName('Data Penduduk');
            $writer->addRow($this->stringRow(self::COLUMNS));

            Resident::query()
                ->with(['family.region.parent.parent', 'region.parent.parent'])
                ->orderBy('name')
                ->chunk(500, function ($residents) use ($writer): void {
                    foreach ($residents as $resident) {
                        $legacyData = $resident->opensid_data ?? [];
                        $values = array_fill_keys(self::COLUMNS, '');
                        foreach ($legacyData as $column => $value) {
                            if (array_key_exists($column, $values)) {
                                $values[$column] = $value ?? '';
                            }
                        }

                        $values['alamat'] = $resident->family?->address ?: ($resident->address ?? '');
                        $region = $resident->region;
                        if ($region === null) {
                            $region = $resident->family?->region;
                        }
                        if ($region !== null) {
                            $values['dusun'] = $region->parent?->parent?->name ?? '';
                            $values['rw'] = $region->parent?->name ?? '';
                            $values['rt'] = $region->name;
                        } else {
                            $values['dusun'] = $resident->dusun ?? '';
                            $values['rw'] = $resident->rw ?? '';
                            $values['rt'] = $resident->rt ?? '';
                        }
                        $values['nama'] = $resident->name;
                        $values['no_kk'] = $resident->family?->kk_number ?? $resident->kk_number ?? '';
                        $values['nik'] = $resident->nik;
                        $values['sex'] = $resident->gender === 'L' ? '1' : '2';
                        $values['tanggallahir'] = $resident->birth_date?->format('Y-m-d') ?? '';
                        $relationshipCode = $this->openSidRelationshipCode($resident->family_relationship);
                        if ($relationshipCode !== null) {
                            $values['kk_level'] = $relationshipCode;
                        } elseif ($resident->family_relationship === 'lainnya' && $values['kk_level'] === '') {
                            $values['kk_level'] = '11';
                        }
                        $values['status_dasar'] = $resident->status === 'active'
                            ? ($values['status_dasar'] ?: '1')
                            : (in_array((string) $values['status_dasar'], ['2', '3', '4', '6', '9'], true) ? $values['status_dasar'] : '3');

                        $writer->addRow($this->stringRow(array_values($values)));
                    }
                });
        } finally {
            $writer->close();
        }
    }

    /**
     * @param  array<int, mixed>  $cells
     * @return array<int, string>
     */
    private function validatedHeaders(array $cells): array
    {
        $headers = array_map(fn ($value) => trim((string) $value), $cells);
        if (isset($headers[0])) {
            $headers[0] = ltrim($headers[0], "\xEF\xBB\xBF");
        }
        while ($headers !== [] && end($headers) === '') {
            array_pop($headers);
        }

        $duplicates = array_diff_assoc($headers, array_unique($headers));
        $unknown = array_diff($headers, self::COLUMNS);
        $missing = array_diff(self::COLUMNS, $headers);

        if ($duplicates !== [] || $unknown !== [] || $missing !== []) {
            $details = [];
            if ($missing !== []) {
                $details[] = 'kolom hilang: '.implode(', ', $missing);
            }
            if ($unknown !== []) {
                $details[] = 'kolom tidak dikenal: '.implode(', ', $unknown);
            }
            if ($duplicates !== []) {
                $details[] = 'judul kolom duplikat: '.implode(', ', array_unique($duplicates));
            }

            throw ValidationException::withMessages([
                'import' => 'Format kolom tidak cocok dengan OpenSID Umum. '.implode('; ', $details).'.',
            ]);
        }

        return $headers;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, mixed>  $cells
     * @param  array<int, string>  $errors
     * @return array<string, string>|null
     */
    private function rowData(array $headers, array $cells, int $rowNumber, array &$errors): ?array
    {
        $data = [];
        foreach ($headers as $index => $header) {
            $value = $cells[$index] ?? null;
            if (in_array($header, ['nik', 'no_kk'], true) && $value !== null && $value !== '' && ! is_string($value)) {
                $errors[] = "Baris {$rowNumber}: kolom {$header} harus disimpan sebagai teks agar 16 digit tidak berubah oleh Excel.";

                return null;
            }

            $data[$header] = $this->stringValue($value);
        }

        return $data;
    }

    /**
     * @param  array<string, string>  $source
     * @param  array<int, string>  $errors
     * @return array<string, mixed>|null
     */
    private function validatedResidentData(array $source, int $rowNumber, array &$errors): ?array
    {
        $gender = match (mb_strtolower(trim($source['sex']))) {
            '1', 'l', 'lk', 'laki-laki' => 'L',
            '2', 'p', 'pr', 'perempuan' => 'P',
            default => '',
        };
        $nik = trim($source['nik']);
        $kkNumber = trim($source['no_kk']);
        if ($kkNumber === '0' || $kkNumber === '-') {
            $kkNumber = '';
        }

        $birthDate = trim($source['tanggallahir']);
        if ($birthDate !== '' && ! $this->isValidDate($birthDate)) {
            $errors[] = "Baris {$rowNumber}: tanggal lahir harus berformat YYYY-MM-DD.";

            return null;
        }

        $statusDasar = trim($source['status_dasar']);
        if ($statusDasar !== '' && ! in_array($statusDasar, ['1', '2', '3', '4', '6', '9'], true)) {
            $errors[] = "Baris {$rowNumber}: kode status_dasar {$statusDasar} tidak dikenal oleh OpenSID.";

            return null;
        }

        $data = [
            'nik' => $nik,
            'kk_number' => $kkNumber,
            'name' => trim($source['nama']),
            'gender' => $gender,
            'birth_date' => $birthDate !== '' ? $birthDate : null,
            'address' => trim($source['alamat']) ?: null,
            'dusun' => $this->cleanRegionValue($source['dusun']),
            'rw' => $this->cleanRegionValue($source['rw']),
            'rt' => $this->cleanRegionValue($source['rt']),
            'family_relationship' => $this->familyRelationship($source['kk_level']),
            'status' => $statusDasar === '' ? null : ($statusDasar === '1' ? 'active' : 'inactive'),
            'opensid_data' => array_filter(
                array_diff_key($source, array_flip(self::CORE_COLUMNS)),
                fn (string $value): bool => $value !== ''
            ),
        ];

        $validator = Validator::make($data, [
            'nik' => ['required', 'digits:16'],
            'kk_number' => ['nullable', 'digits:16'],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', 'in:L,P'],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'address' => ['nullable', 'string', 'max:2000'],
            'dusun' => ['nullable', 'string', 'max:50'],
            'rw' => ['nullable', 'string', 'max:4', 'regex:/^[0-9]{3,4}$/'],
            'rt' => ['nullable', 'string', 'max:4', 'regex:/^[0-9]{3,4}$/'],
            'family_relationship' => ['nullable', 'in:kepala_keluarga,suami,istri,anak,orang_tua,lainnya'],
            'status' => ['nullable', 'in:active,inactive'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari 16 digit.',
            'kk_number.digits' => 'Nomor KK harus terdiri dari 16 digit.',
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama tidak boleh lebih dari 255 karakter.',
            'gender.required' => 'Jenis kelamin harus berisi 1/L atau 2/P.',
            'gender.in' => 'Jenis kelamin harus berisi 1/L atau 2/P.',
            'birth_date.date_format' => 'Tanggal lahir harus berformat YYYY-MM-DD.',
            'birth_date.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'address.max' => 'Alamat tidak boleh lebih dari 2.000 karakter.',
            'dusun.max' => 'Nama dusun tidak boleh lebih dari 50 karakter.',
            'rw.regex' => 'RW harus terdiri dari 3 atau 4 angka.',
            'rt.regex' => 'RT harus terdiri dari 3 atau 4 angka.',
        ]);

        if ($validator->fails()) {
            $fieldErrors = collect($validator->errors()->messages())
                ->map(fn (array $messages, string $field): string => $field.': '.implode(' ', $messages))
                ->implode('; ');
            $errors[] = "Baris {$rowNumber}: {$fieldErrors}";

            return null;
        }

        return $data;
    }

    private function findOrCreateRegion(?string $dusunName, ?string $rwName, ?string $rtName): ?Region
    {
        if (! $dusunName || ! $rwName || ! $rtName) {
            return null;
        }

        $dusun = $this->findOrCreateRegionLevel($dusunName, 'dusun', null);
        $rw = $this->findOrCreateRegionLevel($rwName, 'rw', $dusun->getKey());
        $rt = $this->findOrCreateRegionLevel($rtName, 'rt', $rw->getKey());
        $rw->setRelation('parent', $dusun);
        $rt->setRelation('parent', $rw);

        return $rt;
    }

    private function findOrCreateRegionLevel(string $name, string $type, ?int $parentId): Region
    {
        $query = Region::query()
            ->where('type', $type)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)]);

        if ($parentId === null) {
            $query->whereNull('parent_id');
        } else {
            $query->where('parent_id', $parentId);
        }

        return $query->first() ?? Region::create([
            'name' => $name,
            'type' => $type,
            'parent_id' => $parentId,
        ]);
    }

    private function findOrCreateFamily(?string $kkNumber, ?string $address, ?Region $region): ?Family
    {
        if (! $kkNumber) {
            return null;
        }

        $family = Family::query()->firstOrNew(['kk_number' => $kkNumber]);
        $family->address = $family->address ?: $address;
        $family->region_id ??= $region?->getKey();
        $family->save();

        return $family;
    }

    private function familyRelationship(string $value): ?string
    {
        return match (mb_strtolower(trim($value))) {
            '1', 'kepala keluarga', 'kepala_keluarga' => 'kepala_keluarga',
            '2', 'suami' => 'suami',
            '3', 'istri' => 'istri',
            '4', 'anak' => 'anak',
            '7', 'orangtua', 'orang tua', 'orang_tua' => 'orang_tua',
            default => trim($value) === '' ? null : 'lainnya',
        };
    }

    private function openSidRelationshipCode(?string $relationship): ?string
    {
        return match ($relationship) {
            'kepala_keluarga' => '1',
            'suami' => '2',
            'istri' => '3',
            'anak' => '4',
            'orang_tua' => '7',
            default => null,
        };
    }

    private function cleanRegionValue(string $value): ?string
    {
        $value = trim(ltrim($value, "'"));

        return in_array($value, ['', '-', '0'], true) ? null : $value;
    }

    private function isValidDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function stringValue(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_float($value) && floor($value) === $value) {
            return (string) (int) $value;
        }

        return trim((string) ($value ?? ''));
    }

    /**
     * @param  array<int, string>  $values
     */
    private function stringRow(array $values): Row
    {
        return new Row(array_map(
            fn (string $value): StringCell => new StringCell($value, null),
            $values
        ));
    }
}

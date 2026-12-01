<?php

namespace App\Services;

use App\Models\LetterFormat;
use App\Models\VillageIdentity;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LetterNumberingService
{
    public function next(LetterFormat $format, array $village, ?\DateTimeInterface $date = null): string
    {
        $date ??= now();
        $year = (int) $date->format('Y');

        return DB::transaction(function () use ($format, $village, $date, $year): string {
            $now = now();
            DB::table('letter_number_counters')->insertOrIgnore([
                'letter_format_id' => $format->getKey(),
                'year' => $year,
                'last_number' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $counter = DB::table('letter_number_counters')
                ->where('letter_format_id', $format->getKey())
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if ($counter === null) {
                throw new \RuntimeException('Nomor urut surat gagal disiapkan.');
            }

            $identity = VillageIdentity::query()->find(1);
            for ($attempt = 0; $attempt < 100; $attempt++) {
                $sequence = (int) $counter->last_number + 1;
                DB::table('letter_number_counters')
                    ->where('id', $counter->id)
                    ->update([
                        'last_number' => $sequence,
                        'updated_at' => $now,
                    ]);
                $counter->last_number = $sequence;
                $tokens = [
                    'kode_surat' => $format->code ?: 'SURAT',
                    'nomor' => (string) $sequence,
                    'kode_desa' => $identity?->village_code ?: ($village['slug'] ?? ''),
                    'bulan_romawi' => $this->romanMonth((int) $date->format('n')),
                    'tahun' => $date->format('Y'),
                ];

                $letterNumber = preg_replace_callback(
                    '/\[([a-z_]+)(?:,(\d+))?\]/i',
                    static function (array $matches) use ($tokens): string {
                        $token = strtolower($matches[1]);
                        if (! array_key_exists($token, $tokens)) {
                            throw ValidationException::withMessages([
                                'number_format' => "Token penomoran [{$token}] tidak dikenal.",
                            ]);
                        }

                        $value = $tokens[$token];
                        if ($token === 'nomor' && isset($matches[2])) {
                            $width = (int) $matches[2];
                            if ($width < 1 || $width > 10) {
                                throw ValidationException::withMessages([
                                    'number_format' => 'Lebar nomor surat harus antara 1 dan 10 digit.',
                                ]);
                            }

                            $value = str_pad($value, $width, '0', STR_PAD_LEFT);
                        }

                        return $value;
                    },
                    $format->number_format,
                );

                if ($letterNumber === null) {
                    throw new \RuntimeException('Format nomor surat tidak dapat diproses.');
                }
                if (strlen($letterNumber) > 100) {
                    throw ValidationException::withMessages([
                        'number_format' => 'Nomor surat hasil format melebihi batas 100 karakter.',
                    ]);
                }

                if (! DB::table('issued_letters')->where('letter_number', $letterNumber)->exists()) {
                    return $letterNumber;
                }
            }

            throw ValidationException::withMessages([
                'number_format' => 'Tidak ditemukan nomor surat yang belum digunakan. Periksa pola penomoran format ini.',
            ]);
        });
    }

    private function romanMonth(int $month): string
    {
        return [
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
        ][$month] ?? '';
    }
}

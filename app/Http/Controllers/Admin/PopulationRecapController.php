<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Resident;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PopulationRecapController extends Controller
{
    public function __invoke(Request $request): View
    {
        $today = CarbonImmutable::today();
        $ageGroups = [
            '0–5 tahun' => 0,
            '6–12 tahun' => 0,
            '13–17 tahun' => 0,
            '18–59 tahun' => 0,
            '60 tahun ke atas' => 0,
            'Usia tidak diketahui' => 0,
        ];
        $genderCounts = ['Laki-laki' => 0, 'Perempuan' => 0, 'Tidak diketahui' => 0];
        $dusunCounts = [];
        $residentCounts = ['total' => 0, 'active' => 0, 'inactive' => 0];

        foreach (Resident::query()->select(['gender', 'birth_date', 'dusun', 'status'])->cursor() as $resident) {
            $residentCounts['total']++;

            if ($resident->status !== 'active') {
                $residentCounts['inactive']++;

                continue;
            }

            $residentCounts['active']++;

            match ($resident->gender) {
                'L' => $genderCounts['Laki-laki']++,
                'P' => $genderCounts['Perempuan']++,
                default => $genderCounts['Tidak diketahui']++,
            };

            $dusun = trim((string) $resident->dusun) ?: 'Belum diisi';
            $dusunCounts[$dusun] = ($dusunCounts[$dusun] ?? 0) + 1;

            if ($resident->birth_date === null || $resident->birth_date->greaterThan($today)) {
                $ageGroups['Usia tidak diketahui']++;

                continue;
            }

            $age = (int) $resident->birth_date->diffInYears($today);
            $ageGroup = match (true) {
                $age <= 5 => '0–5 tahun',
                $age <= 12 => '6–12 tahun',
                $age <= 17 => '13–17 tahun',
                $age <= 59 => '18–59 tahun',
                default => '60 tahun ke atas',
            };
            $ageGroups[$ageGroup]++;
        }

        uksort($dusunCounts, 'strcasecmp');

        return view('admin.population-recap.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'asOfDate' => $today,
            'ageGroups' => $ageGroups,
            'genderCounts' => $genderCounts,
            'dusunCounts' => $dusunCounts,
            'residentCounts' => $residentCounts,
        ]);
    }
}

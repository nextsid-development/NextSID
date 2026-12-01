<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Family;
use App\Models\Region;
use App\Models\Resident;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PopulationStatisticController extends Controller
{
    public function index(Request $request): View
    {
        $active = Resident::query()->where('status', 'active');
        $groups = collect([
            ['Laki-laki', (clone $active)->where('gender', 'L')->count()],
            ['Perempuan', (clone $active)->where('gender', 'P')->count()],
        ]);

        $ageGroups = collect([
            ['0-4', $this->ageCount($active, 0, 4)],
            ['5-9', $this->ageCount($active, 5, 9)],
            ['10-14', $this->ageCount($active, 10, 14)],
            ['15-19', $this->ageCount($active, 15, 19)],
            ['20-24', $this->ageCount($active, 20, 24)],
            ['25-29', $this->ageCount($active, 25, 29)],
            ['30-34', $this->ageCount($active, 30, 34)],
            ['35-39', $this->ageCount($active, 35, 39)],
            ['40-44', $this->ageCount($active, 40, 44)],
            ['45-49', $this->ageCount($active, 45, 49)],
            ['50-54', $this->ageCount($active, 50, 54)],
            ['55-59', $this->ageCount($active, 55, 59)],
            ['60+', $this->ageCount($active, 60, null)],
        ]);

        $dusun = Region::query()
            ->where('type', 'dusun')
            ->orderBy('name')
            ->get()
            ->map(function (Region $region): Region {
                $region->setAttribute(
                    'residents_count',
                    Resident::query()->where('status', 'active')->where('dusun', $region->name)->count()
                );

                return $region;
            });

        return view('admin.population-statistics.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'genderGroups' => $groups,
            'ageGroups' => $ageGroups,
            'dusun' => $dusun,
            'activeResidents' => (clone $active)->count(),
            'families' => Family::query()->count(),
        ]);
    }

    private function ageCount($query, int $minimum, ?int $maximum): int
    {
        $today = now()->startOfDay();
        $upper = $today->copy()->subYears($minimum)->toDateString();
        $lower = $maximum === null
            ? null
            : $today->copy()->subYears($maximum + 1)->addDay()->toDateString();

        $builder = clone $query;
        $builder->whereDate('birth_date', '<=', $upper);

        if ($lower !== null) {
            $builder->whereDate('birth_date', '>', $lower);
        }

        return $builder->count();
    }
}

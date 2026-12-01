<?php

namespace App\Services;

use App\Models\Resident;
use Illuminate\Support\Facades\Schema;

class PublicPopulationInsights
{
    /**
     * @return array{
     *     total: int,
     *     productive: int,
     *     elderly: int,
     *     children: int,
     *     unclassified: int,
     *     men: int,
     *     women: int,
     *     productive_percent: float,
     *     elderly_percent: float,
     *     men_percent: float,
     *     women_percent: float,
     *     date: string
     * }|null
     */
    public function summary(): ?array
    {
        if (! Schema::hasTable('residents')) {
            return null;
        }

        $today = now()->startOfDay();
        $age15Cutoff = $today->copy()->subYears(15)->toDateString();
        $age65Cutoff = $today->copy()->subYears(65)->toDateString();
        $residents = Resident::query()->where('status', 'active');

        $total = (clone $residents)->count();
        $children = (clone $residents)
            ->whereNotNull('birth_date')
            ->whereDate('birth_date', '>', $age15Cutoff)
            ->whereDate('birth_date', '<=', $today->toDateString())
            ->count();
        $productive = (clone $residents)
            ->whereNotNull('birth_date')
            ->whereDate('birth_date', '<=', $age15Cutoff)
            ->whereDate('birth_date', '>', $age65Cutoff)
            ->count();
        $elderly = (clone $residents)
            ->whereNotNull('birth_date')
            ->whereDate('birth_date', '<=', $age65Cutoff)
            ->count();
        $men = (clone $residents)->where('gender', 'L')->count();
        $women = (clone $residents)->where('gender', 'P')->count();
        $classified = $children + $productive + $elderly;

        return [
            'total' => $total,
            'productive' => $productive,
            'elderly' => $elderly,
            'children' => $children,
            'unclassified' => max(0, $total - $classified),
            'men' => $men,
            'women' => $women,
            'productive_percent' => $total > 0 ? round($productive / $total * 100, 1) : 0,
            'elderly_percent' => $total > 0 ? round($elderly / $total * 100, 1) : 0,
            'men_percent' => $total > 0 ? round($men / $total * 100, 1) : 0,
            'women_percent' => $total > 0 ? round($women / $total * 100, 1) : 0,
            'date' => $today->translatedFormat('d F Y'),
        ];
    }
}

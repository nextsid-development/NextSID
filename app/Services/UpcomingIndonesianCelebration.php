<?php

namespace App\Services;

use Carbon\CarbonImmutable;

class UpcomingIndonesianCelebration
{
    private const CELEBRATIONS = [
        ['month' => 4, 'day' => 21, 'name' => 'Hari Kartini', 'category' => 'Peringatan Nasional', 'theme' => 'nasional'],
        ['month' => 5, 'day' => 2, 'name' => 'Hari Pendidikan Nasional', 'category' => 'Peringatan Nasional', 'theme' => 'nasional'],
        ['month' => 5, 'day' => 20, 'name' => 'Hari Kebangkitan Nasional', 'category' => 'Peringatan Nasional', 'theme' => 'kemerdekaan'],
        ['month' => 6, 'day' => 1, 'name' => 'Hari Lahir Pancasila', 'category' => 'Peringatan Nasional', 'theme' => 'nasional'],
        ['month' => 8, 'day' => 17, 'name' => 'HUT Kemerdekaan RI', 'category' => 'Hari Libur Nasional', 'theme' => 'kemerdekaan'],
        ['month' => 10, 'day' => 2, 'name' => 'Hari Batik Nasional', 'category' => 'Peringatan Nasional', 'theme' => 'nasional'],
        ['month' => 10, 'day' => 28, 'name' => 'Hari Sumpah Pemuda', 'category' => 'Peringatan Nasional', 'theme' => 'kemerdekaan'],
        ['month' => 11, 'day' => 10, 'name' => 'Hari Pahlawan', 'category' => 'Peringatan Nasional', 'theme' => 'kemerdekaan'],
        ['month' => 12, 'day' => 22, 'name' => 'Hari Ibu Nasional', 'category' => 'Peringatan Nasional', 'theme' => 'nasional'],
        ['month' => 12, 'day' => 25, 'name' => 'Hari Raya Natal', 'category' => 'Hari Besar Keagamaan', 'theme' => 'natal'],
    ];

    /**
     * @return array{category: string, date: string, day: int, month: int, name: string, theme: string}|null
     */
    public function next(): ?array
    {
        $today = CarbonImmutable::now(config('app.timezone'))->startOfDay();
        $events = [];

        foreach ([$today->year, $today->year + 1] as $year) {
            foreach (self::CELEBRATIONS as $celebration) {
                $date = CarbonImmutable::create(
                    $year,
                    $celebration['month'],
                    $celebration['day'],
                    0,
                    0,
                    0,
                    config('app.timezone'),
                );

                if ($date->greaterThanOrEqualTo($today)) {
                    $events[] = [...$celebration, 'date' => $date->toDateString()];
                }
            }
        }

        usort($events, fn (array $first, array $second): int => $first['date'] <=> $second['date']);

        return $events[0] ?? null;
    }
}

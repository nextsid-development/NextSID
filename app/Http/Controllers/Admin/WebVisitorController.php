<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebDailyVisitor;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class WebVisitorController extends Controller
{
    private const PERIODS = ['today', 'yesterday', 'week', 'month', 'year', 'all'];

    public function index(Request $request): View
    {
        $period = $request->query('period', 'all');
        abort_unless(in_array($period, self::PERIODS, true), 404);

        $today = CarbonImmutable::today();
        $weekStart = $today->startOfWeek();
        $monthStart = $today->startOfMonth();
        $yearStart = $today->startOfYear();

        $summary = [
            'today' => $this->totalBetween($today, $today),
            'yesterday' => $this->totalBetween($today->subDay(), $today->subDay()),
            'week' => $this->totalBetween($weekStart, $weekStart->endOfWeek()),
            'month' => $this->totalBetween($monthStart, $monthStart->endOfMonth()),
            'year' => $this->totalBetween($yearStart, $yearStart->endOfYear()),
            'all' => WebDailyVisitor::query()->sum('visit_count'),
        ];

        [$start, $end] = match ($period) {
            'today' => [$today, $today],
            'yesterday' => [$today->subDay(), $today->subDay()],
            'week' => [$weekStart, $weekStart->endOfWeek()],
            'month' => [$monthStart, $monthStart->endOfMonth()],
            'year' => [$yearStart, $yearStart->endOfYear()],
            default => [null, null],
        };

        $records = WebDailyVisitor::query()
            ->when($start !== null, fn ($query) => $query->whereBetween('visit_date', [$start->toDateString(), $end->toDateString()]))
            ->orderBy('visit_date')
            ->get();

        $groupFormat = match ($period) {
            'year' => 'Y-m',
            'all' => 'Y',
            default => 'Y-m-d',
        };

        $rows = $records
            ->groupBy(fn (WebDailyVisitor $record): string => $record->visit_date->format($groupFormat))
            ->map(fn (Collection $group, string $key): array => [
                'label' => $this->label($key, $period),
                'visits' => $group->sum('visit_count'),
            ])
            ->values();

        return view('admin.web.visitors.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'period' => $period,
            'summary' => $summary,
            'rows' => $rows,
            'total' => $rows->sum('visits'),
        ]);
    }

    private function totalBetween(CarbonImmutable $start, CarbonImmutable $end): int
    {
        return (int) WebDailyVisitor::query()
            ->whereBetween('visit_date', [$start->toDateString(), $end->toDateString()])
            ->sum('visit_count');
    }

    private function label(string $key, string $period): string
    {
        if ($period === 'all') {
            return $key;
        }

        if ($period === 'year') {
            return CarbonImmutable::createFromFormat('!Y-m', $key)->translatedFormat('F Y');
        }

        return CarbonImmutable::parse($key)->format('d-m-Y');
    }
}

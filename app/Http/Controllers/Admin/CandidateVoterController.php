<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Resident;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class CandidateVoterController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'election_date' => ['nullable', 'date_format:Y-m-d'],
            'gender' => ['nullable', 'in:L,P'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $electionDate = CarbonImmutable::parse($filters['election_date'] ?? today()->toDateString());
        $cutoffDate = $electionDate->subYears(17)->toDateString();
        $nationality = $this->jsonTextExpression('warganegara_id');
        $maritalStatus = $this->jsonTextExpression('status_kawin');
        $occupation = $this->jsonTextExpression('pekerjaan_id');

        $candidates = Resident::query()
            ->with(['family.region.parent.parent'])
            ->where('status', 'active')
            ->whereRaw($nationality.' = ?', ['1'])
            ->whereNotNull(DB::raw($occupation))
            ->whereRaw($occupation.' NOT IN (?, ?)', ['6', '7'])
            ->where(function (Builder $query) use ($cutoffDate, $maritalStatus): void {
                $query->whereDate('birth_date', '<=', $cutoffDate)
                    ->orWhereRaw($maritalStatus.' IN (?, ?, ?)', ['2', '3', '4']);
            })
            ->when(isset($filters['gender']), fn (Builder $query) => $query->where('gender', $filters['gender']))
            ->when(filled($filters['search'] ?? null), function (Builder $query) use ($filters): void {
                $search = trim($filters['search']);
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('nik', 'like', '%'.$search.'%')
                        ->orWhere('kk_number', 'like', '%'.$search.'%')
                        ->orWhereHas('family', fn (Builder $family) => $family->where('kk_number', 'like', '%'.$search.'%'));
                });
            })
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return view('admin.candidate-voters.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'candidates' => $candidates,
            'electionDate' => $electionDate,
            'gender' => $filters['gender'] ?? '',
            'search' => trim($filters['search'] ?? ''),
        ]);
    }

    private function jsonTextExpression(string $key): string
    {
        $path = '$.'.$key;

        return match (DB::connection()->getDriverName()) {
            'sqlite' => "CAST(json_extract(opensid_data, '{$path}') AS TEXT)",
            'mysql', 'mariadb' => "CAST(JSON_UNQUOTE(JSON_EXTRACT(opensid_data, '{$path}')) AS CHAR)",
            default => throw new RuntimeException('Filter calon pemilih memerlukan database MySQL, MariaDB, atau SQLite.'),
        };
    }
}

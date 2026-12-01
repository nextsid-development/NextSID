<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Family;
use App\Models\IssuedLetter;
use App\Models\PopulationLog;
use App\Models\Region;
use App\Models\Resident;
use App\Models\VillageModule;
use App\Models\VillageOfficial;
use App\Models\WebComment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $canViewPopulation = ! $user->isPreviewAccount()
            && $user->hasGroupPermission('kependudukan')
            && ! $user->isDusunHeadAccount();
        $canViewOfficials = ! $user->isPreviewAccount() && $user->hasGroupPermission('info-desa');
        $canViewLetters = ! $user->isPreviewAccount() && $user->hasGroupPermission('layanan-surat');
        $canViewAdminWeb = $user->hasGroupPermission('admin-web') && ! $user->isPreviewAccount();
        $today = now()->startOfDay();
        $age18Cutoff = $today->copy()->subYears(18)->toDateString();
        $age60Cutoff = $today->copy()->subYears(60)->toDateString();
        $adminWebModule = Schema::hasTable('village_modules')
            ? VillageModule::query()->find('admin-web')
            : null;
        $adminWebEnabled = $canViewAdminWeb && ($adminWebModule === null
            || ($adminWebModule->is_available && $adminWebModule->is_enabled));

        return view('admin.dashboard', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'canViewPopulation' => $canViewPopulation,
            'canCreateResidents' => $user->hasGroupPermission('kependudukan', 2),
            'canViewOfficials' => $canViewOfficials,
            'canViewLetters' => $canViewLetters,
            'canViewRegion' => $user->hasGroupPermission('info-desa'),
            'totalResidents' => $canViewPopulation ? Resident::count() : 0,
            'activeResidents' => $canViewPopulation ? Resident::where('status', 'active')->count() : 0,
            'inactiveResidents' => $canViewPopulation ? Resident::where('status', 'inactive')->count() : 0,
            'men' => $canViewPopulation ? Resident::where('gender', 'L')->count() : 0,
            'women' => $canViewPopulation ? Resident::where('gender', 'P')->count() : 0,
            'residentAgeGroups' => $canViewPopulation ? [
                'children' => Resident::query()->whereNotNull('birth_date')->whereDate('birth_date', '>', $age18Cutoff)->count(),
                'productive' => Resident::query()->whereNotNull('birth_date')->whereDate('birth_date', '<=', $age18Cutoff)->whereDate('birth_date', '>', $age60Cutoff)->count(),
                'elderly' => Resident::query()->whereNotNull('birth_date')->whereDate('birth_date', '<=', $age60Cutoff)->count(),
                'unknown' => Resident::query()->whereNull('birth_date')->count(),
            ] : ['children' => 0, 'productive' => 0, 'elderly' => 0, 'unknown' => 0],
            'totalFamilies' => $canViewPopulation ? Family::count() : 0,
            'regionCounts' => $user->hasGroupPermission('info-desa') ? Region::query()
                ->select('type')
                ->selectRaw('COUNT(*) as total')
                ->groupBy('type')
                ->pluck('total', 'type') : collect(),
            'activeOfficials' => $canViewOfficials ? VillageOfficial::where('is_active', true)->count() : 0,
            'draftLetters' => $canViewLetters ? IssuedLetter::where('status', IssuedLetter::STATUS_DRAFT)->count() : 0,
            'issuedLetters' => $canViewLetters ? IssuedLetter::where('status', IssuedLetter::STATUS_ISSUED)->count() : 0,
            'monthlyIssuedLetters' => $canViewLetters ? IssuedLetter::query()
                ->whereNotNull('issued_at')
                ->whereBetween('issued_at', [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()])
                ->count() : 0,
            'pendingComments' => $adminWebEnabled
                ? WebComment::query()
                    ->whereNull('parent_id')
                    ->where('status', WebComment::STATUS_PENDING)
                    ->count()
                : null,
            'recentPopulationLogs' => $canViewPopulation ? PopulationLog::query()
                ->with('resident')
                ->latest()
                ->limit(5)
                ->get() : collect(),
            'recentLetters' => $canViewLetters ? IssuedLetter::query()
                ->with('resident')
                ->orderByDesc('letter_date')
                ->orderByDesc('id')
                ->limit(6)
                ->get() : collect(),
        ]);
    }
}

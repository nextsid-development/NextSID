<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GroupCategory;
use App\Models\Institution;
use App\Models\InstitutionCategory;
use App\Models\PopulationSupplement;
use App\Models\Resident;
use App\Models\ResidentGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VillageOrganizationController extends Controller
{
    public function institutions(Request $request): View
    {
        return view('admin.organizations.institutions', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'categories' => InstitutionCategory::query()->orderBy('sort_order')->orderBy('name')->get(),
            'institutions' => Institution::query()->with('category')->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    public function storeInstitution(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:institution_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'leader_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'boolean'],
        ]);

        Institution::query()->create($data);

        return back()->with('status', 'Lembaga desa berhasil ditambahkan.');
    }

    public function updateInstitution(Request $request, Institution $institution): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:institution_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'leader_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'boolean'],
        ]);

        $institution->update($data);

        return back()->with('status', 'Lembaga desa berhasil diperbarui.');
    }

    public function destroyInstitution(Institution $institution): RedirectResponse
    {
        $institution->delete();

        return back()->with('status', 'Lembaga desa berhasil dihapus.');
    }

    public function institutionCategories(Request $request): View
    {
        return view('admin.organizations.institution-categories', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'categories' => InstitutionCategory::query()->withCount('institutions')->orderBy('sort_order')->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    public function storeInstitutionCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:institution_categories,name'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ]);

        InstitutionCategory::query()->create($data);

        return back()->with('status', 'Kategori lembaga berhasil ditambahkan.');
    }

    public function destroyInstitutionCategory(InstitutionCategory $category): RedirectResponse
    {
        if ($category->institutions()->exists()) {
            throw ValidationException::withMessages(['category' => 'Kategori masih digunakan oleh lembaga desa.']);
        }

        $category->delete();

        return back()->with('status', 'Kategori lembaga berhasil dihapus.');
    }

    public function residentGroups(Request $request): View
    {
        return view('admin.organizations.resident-groups', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'categories' => GroupCategory::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'groups' => ResidentGroup::query()->with('category')->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    public function storeResidentGroup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:group_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'leader_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'boolean'],
        ]);

        ResidentGroup::query()->create($data);

        return back()->with('status', 'Kelompok penduduk berhasil ditambahkan.');
    }

    public function groupCategories(Request $request): View
    {
        return view('admin.organizations.group-categories', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'categories' => GroupCategory::query()->withCount('groups')->orderBy('sort_order')->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    public function storeGroupCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:group_categories,name'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ]);

        GroupCategory::query()->create($data);

        return back()->with('status', 'Kategori kelompok berhasil ditambahkan.');
    }

    public function supplements(Request $request): View
    {
        return view('admin.organizations.supplements', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'supplements' => PopulationSupplement::query()->withCount('residents')->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    public function storeSupplement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'boolean'],
        ]);
        $data['slug'] = Str::slug($data['name']);

        if ($data['slug'] === '' || PopulationSupplement::query()->where('slug', $data['slug'])->exists()) {
            throw ValidationException::withMessages(['name' => 'Nama data suplemen menghasilkan slug yang sama atau tidak valid.']);
        }

        PopulationSupplement::query()->create($data);

        return back()->with('status', 'Data suplemen berhasil ditambahkan.');
    }

    public function supplementMembers(Request $request, PopulationSupplement $supplement): View
    {
        $search = trim((string) $request->query('search', ''));

        $members = $supplement->residents()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')->orWhere('nik', 'like', '%'.$search.'%');
            }))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.organizations.supplement-members', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'supplement' => $supplement,
            'members' => $members,
            'search' => $search,
        ]);
    }

    public function attachSupplementMember(Request $request, PopulationSupplement $supplement): RedirectResponse
    {
        $data = $request->validate([
            'resident_id' => ['required', 'integer', 'exists:residents,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $supplement->residents()->syncWithoutDetaching([
            $data['resident_id'] => ['note' => $data['note'] ?: null],
        ]);

        return back()->with('status', 'Anggota berhasil ditambahkan ke data suplemen.');
    }

    public function detachSupplementMember(PopulationSupplement $supplement, Resident $resident): RedirectResponse
    {
        $supplement->residents()->detach($resident->id);

        return back()->with('status', 'Anggota berhasil dikeluarkan dari data suplemen.');
    }
}

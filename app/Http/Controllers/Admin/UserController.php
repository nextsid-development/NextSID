<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Region;
use App\Models\User;
use App\Models\UserGroup;
use App\Models\VillageOfficial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $users = User::query()
            ->with('userGroup')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->orderByDesc('is_admin')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'users' => $users,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new User(['role' => 'operator', 'is_active' => true]), false);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(['administrator', 'operator'])],
            'user_group_id' => ['required', 'integer', Rule::exists('user_groups', 'id')->where(fn ($query) => $query->where('is_active', true))],
            'village_official_id' => ['nullable', 'integer', Rule::exists('village_officials', 'id')->where(fn ($query) => $query->where('is_active', true))],
            'dusun_region_id' => ['nullable', 'integer', Rule::exists('regions', 'id')->where(fn ($query) => $query->where('type', 'dusun'))],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'is_active' => ['required', 'boolean'],
        ]);
        $data['is_admin'] = $data['role'] === 'administrator';
        $selectedGroup = UserGroup::query()->findOrFail($data['user_group_id']);
        $this->applyDusunAssignment($data, $selectedGroup);
        $data['is_admin'] = $selectedGroup->slug === 'administrator';
        $data['role'] = $data['is_admin'] ? 'administrator' : 'operator';

        User::create($data);

        return redirect()
            ->to($request->attributes->get('admin_path').'/pengguna')
            ->with('status', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(Request $request, User $user): View
    {
        return $this->form($request, $user, true);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['administrator', 'operator'])],
            'user_group_id' => ['required', 'integer', Rule::exists('user_groups', 'id')->where(fn ($query) => $query->where('is_active', true))],
            'village_official_id' => ['nullable', 'integer', Rule::exists('village_officials', 'id')->where(fn ($query) => $query->where('is_active', true))],
            'dusun_region_id' => ['nullable', 'integer', Rule::exists('regions', 'id')->where(fn ($query) => $query->where('type', 'dusun'))],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
            'is_active' => ['required', 'boolean'],
        ]);

        $selectedGroup = UserGroup::query()->findOrFail($data['user_group_id']);
        $data['role'] = $selectedGroup->slug === 'administrator' ? 'administrator' : 'operator';

        $this->ensureAdministratorRemains($request, $user, $data);

        if ($user->is($request->user()) && ($data['role'] !== 'administrator' || ! (bool) $data['is_active'])) {
            throw ValidationException::withMessages([
                'role' => 'Akun yang sedang digunakan tidak dapat diturunkan perannya atau dinonaktifkan.',
            ]);
        }

        if (($data['password'] ?? null) === null || $data['password'] === '') {
            unset($data['password']);
        }

        $data['is_admin'] = $data['role'] === 'administrator';
        $this->applyDusunAssignment($data, $selectedGroup);
        $data['is_admin'] = $selectedGroup->slug === 'administrator';
        $data['role'] = $data['is_admin'] ? 'administrator' : 'operator';
        $user->update($data);

        return redirect()
            ->to($request->attributes->get('admin_path').'/pengguna')
            ->with('status', 'Data pengguna berhasil diperbarui.');
    }

    private function form(Request $request, User $user, bool $editing): View
    {
        return view('admin.users.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'user' => $user,
            'editing' => $editing,
            'groups' => UserGroup::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'officials' => VillageOfficial::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'dusunRegions' => Region::query()->where('type', 'dusun')->orderBy('name')->get(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function applyDusunAssignment(array &$data, UserGroup $group): void
    {
        if ($group->slug !== 'kepala-dusun') {
            $data['dusun_region_id'] = null;

            return;
        }

        if (empty($data['village_official_id']) || empty($data['dusun_region_id'])) {
            throw ValidationException::withMessages([
                'village_official_id' => 'Pilih perangkat desa berjabatan Kepala Dusun dan dusun tugasnya.',
                'dusun_region_id' => 'Dusun tugas wajib dipilih untuk akun Kepala Dusun.',
            ]);
        }

        $official = VillageOfficial::query()->where('is_active', true)->findOrFail($data['village_official_id']);

        if (! $official->isHeadOfDusun()) {
            throw ValidationException::withMessages([
                'village_official_id' => 'Perangkat yang dipilih tidak memiliki jabatan Kepala Dusun atau jabatan setara.',
            ]);
        }
    }

    /**
     * @param  array{role: string, is_active: bool|string|int}  $data
     */
    private function ensureAdministratorRemains(Request $request, User $user, array $data): void
    {
        if (! $user->isVillageAdministrator() || ($data['role'] === 'administrator' && (bool) $data['is_active'])) {
            return;
        }

        $anotherActiveAdministratorExists = User::query()
            ->where('id', '!=', $user->getKey())
            ->where('is_active', true)
            ->where(function ($query): void {
                $query->where('is_admin', true)->orWhere('role', 'administrator');
            })
            ->exists();

        if (! $anotherActiveAdministratorExists) {
            throw ValidationException::withMessages([
                'role' => 'Desa harus memiliki setidaknya satu administrator aktif.',
            ]);
        }
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserGroupController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.user-groups.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'groups' => UserGroup::query()->withCount('users')->with('permissions')->orderBy('sort_order')->orderBy('name')->get(),
            'modules' => config('admin-group-permissions'),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new UserGroup(['is_active' => true]), false);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $slug = Str::slug($data['name']);

        if ($slug === '' || UserGroup::query()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['name' => 'Nama grup menghasilkan slug yang sama atau tidak valid.']);
        }

        $group = UserGroup::query()->create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'],
            'is_system' => false,
            'is_active' => $data['is_active'],
            'sort_order' => (int) UserGroup::query()->max('sort_order') + 10,
        ]);
        $this->syncPermissions($group, $this->permissionValues($data));

        return redirect()
            ->to($request->attributes->get('admin_path').'/pengaturan-grup')
            ->with('status', 'Grup pengguna berhasil ditambahkan.');
    }

    public function edit(Request $request, UserGroup $group): View
    {
        return $this->form($request, $group, true);
    }

    public function update(Request $request, UserGroup $group): RedirectResponse
    {
        $data = $this->validatedData($request);
        $name = $data['name'];
        $slug = $group->is_system ? $group->slug : Str::slug($name);

        if (! $group->is_system && ($slug === '' || UserGroup::query()->where('slug', $slug)->whereKeyNot($group->id)->exists())) {
            throw ValidationException::withMessages(['name' => 'Nama grup menghasilkan slug yang sama atau tidak valid.']);
        }

        $group->update([
            'name' => $name,
            'slug' => $slug,
            'description' => $data['description'],
            'is_active' => $data['is_active'],
        ]);
        $this->syncPermissions($group, $this->permissionValues($data));

        return redirect()
            ->to($request->attributes->get('admin_path').'/pengaturan-grup')
            ->with('status', 'Grup pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, UserGroup $group): RedirectResponse
    {
        if ($group->is_system) {
            throw ValidationException::withMessages(['group' => 'Grup sistem tidak dapat dihapus.']);
        }

        if ($group->users()->exists()) {
            throw ValidationException::withMessages(['group' => 'Grup masih digunakan oleh akun pengguna.']);
        }

        $group->delete();

        return redirect()
            ->to($request->attributes->get('admin_path').'/pengaturan-grup')
            ->with('status', 'Grup pengguna berhasil dihapus.');
    }

    private function form(Request $request, UserGroup $group, bool $editing): View
    {
        $group->load('permissions');

        return view('admin.user-groups.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'group' => $group,
            'editing' => $editing,
            'modules' => config('admin-group-permissions'),
            'permissionMap' => $group->permissions->mapWithKeys(fn ($permission) => [
                $permission->module_key => (int) $permission->permissions,
            ]),
        ]);
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('user_groups', 'name')->ignore($request->route('group'))],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'boolean'],
            'permissions_view' => ['nullable', 'array'],
            'permissions_create' => ['nullable', 'array'],
            'permissions_update' => ['nullable', 'array'],
            'permissions_delete' => ['nullable', 'array'],
        ]);

        $data['description'] = trim((string) ($data['description'] ?? '')) ?: null;
        $permissions = $this->permissionValues($data);

        if (((int) ($permissions['dashboard'] ?? 0) & 1) !== 1) {
            throw ValidationException::withMessages([
                'permissions_view.dashboard' => 'Setiap grup aktif harus memiliki akses lihat ke Beranda dashboard.',
            ]);
        }

        return $data;
    }

    private function syncPermissions(UserGroup $group, array $permissions): void
    {
        $allowedModules = collect(config('admin-group-permissions'))->pluck('key');
        $group->permissions()->delete();

        foreach ($allowedModules as $moduleKey) {
            $permission = (int) ($permissions[$moduleKey] ?? 0);

            if ($permission === 0) {
                continue;
            }

            $group->permissions()->create([
                'module_key' => $moduleKey,
                'permissions' => $permission,
            ]);
        }
    }

    private function permissionValues(array $data): array
    {
        $values = [];
        $allowedModules = collect(config('admin-group-permissions'))->pluck('key');

        foreach ($allowedModules as $moduleKey) {
            $permissions = 0;
            $permissions |= array_key_exists($moduleKey, (array) ($data['permissions_view'] ?? [])) ? 1 : 0;
            $permissions |= array_key_exists($moduleKey, (array) ($data['permissions_create'] ?? [])) ? 2 : 0;
            $permissions |= array_key_exists($moduleKey, (array) ($data['permissions_update'] ?? [])) ? 4 : 0;
            $permissions |= array_key_exists($moduleKey, (array) ($data['permissions_delete'] ?? [])) ? 8 : 0;
            $values[$moduleKey] = $permissions;
        }

        return $values;
    }
}

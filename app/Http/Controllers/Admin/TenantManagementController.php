<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TenantProvisioner;
use App\Support\VillageRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PDOException;
use RuntimeException;

class TenantManagementController extends Controller
{
    public function index(Request $request, VillageRegistry $villages, TenantProvisioner $provisioner): View
    {
        return view('admin.tenants.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'tenants' => $villages->all(),
            'hasPlatformPassword' => $provisioner->hasPlatformPassword(),
        ]);
    }

    public function store(Request $request, TenantProvisioner $provisioner): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:63', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', 'not_in:install'],
            'database' => ['required', 'string', 'max:64', 'regex:/\A[a-zA-Z0-9_]+\z/'],
            'domains' => ['nullable', 'string', 'max:2000'],
            'district' => ['nullable', 'string', 'max:150'],
            'regency' => ['nullable', 'string', 'max:150'],
            'create_database' => ['nullable', 'boolean'],
            'admin_name' => ['required', 'string', 'max:150'],
            'admin_email' => ['required', 'email', 'max:255'],
            'admin_password' => ['required', 'string', 'min:12', 'max:255', 'confirmed'],
            'platform_password' => ['required', 'string', 'min:12', 'max:255'],
        ]);

        $domains = $this->parseDomains((string) $request->input('domains'));
        $validator->after(function ($validator) use ($domains): void {
            foreach ($domains as $domain) {
                if (! $this->isValidDomain($domain)) {
                    $validator->errors()->add('domains', "Domain {$domain} tidak valid. Masukkan nama host tanpa skema atau path.");
                }
            }
        });

        if ($validator->fails()) {
            return $this->redirectWithErrors($request, $validator->errors()->toArray());
        }

        $data = $validator->validated();
        $data['create_database'] = $request->boolean('create_database');

        try {
            $provisioner->addTenant($data, $domains, (string) $data['platform_password']);
        } catch (ValidationException $exception) {
            return $this->redirectWithErrors($request, $exception->errors());
        } catch (PDOException $exception) {
            report($exception);

            return $this->redirectWithErrors($request, [
                'database' => 'Koneksi database gagal. Periksa konfigurasi MySQL/MariaDB dan hak akses akun database.',
            ]);
        } catch (RuntimeException $exception) {
            report($exception);

            return $this->redirectWithErrors($request, [
                'database' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->to($request->attributes->get('admin_path').'/tenants')
            ->with('status', 'Tenant '.$data['name'].' berhasil dipasang. Database yang digunakan tetap terpisah dari tenant lain.');
    }

    public function initializePlatformPassword(Request $request, TenantProvisioner $provisioner): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'platform_password' => ['required', 'string', 'min:12', 'max:255', 'confirmed'],
        ]);

        if ($validator->fails()) {
            return $this->redirectWithErrors($request, $validator->errors()->toArray());
        }

        try {
            $provisioner->initializePlatformPassword($validator->validated()['platform_password']);
        } catch (ValidationException $exception) {
            return $this->redirectWithErrors($request, $exception->errors());
        } catch (RuntimeException $exception) {
            report($exception);

            return $this->redirectWithErrors($request, [
                'platform_password' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->to($request->attributes->get('admin_path').'/tenants')
            ->with('status', 'Kunci pengelola platform berhasil dibuat. Simpan kunci ini dengan aman.');
    }

    /**
     * @param  array<string, mixed>  $errors
     */
    private function redirectWithErrors(Request $request, array $errors): RedirectResponse
    {
        return redirect()
            ->back()
            ->withErrors($errors)
            ->withInput($request->except([
                'admin_password',
                'admin_password_confirmation',
                'platform_password',
                'platform_password_confirmation',
            ]));
    }

    /**
     * @return list<string>
     */
    private function parseDomains(string $value): array
    {
        $domains = preg_split('/[\r\n,]+/', $value) ?: [];

        return array_values(array_unique(array_filter(
            array_map(fn (string $domain): string => strtolower(rtrim(trim($domain), '.')), $domains),
            fn (string $domain): bool => $domain !== '',
        )));
    }

    private function isValidDomain(string $domain): bool
    {
        return $domain === 'localhost'
            || filter_var($domain, FILTER_VALIDATE_IP) !== false
            || filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }
}

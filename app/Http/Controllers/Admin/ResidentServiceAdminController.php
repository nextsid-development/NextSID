<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ResidentServiceAccount;
use App\Models\ResidentServiceSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ResidentServiceAdminController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $accounts = ResidentServiceAccount::query()
            ->with('resident')
            ->when(in_array($status, ['pending', 'approved', 'rejected'], true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->whereHas('resident', function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('nik', 'like', '%'.$search.'%');
            }))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.service-registrations.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'accounts' => $accounts,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function show(Request $request, ResidentServiceAccount $account): View
    {
        $account->load(['resident.family', 'approver']);

        return view('admin.service-registrations.show', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'account' => $account,
        ]);
    }

    public function proof(ResidentServiceAccount $account, string $document): BinaryFileResponse
    {
        $path = match ($document) {
            'ktp' => $account->scan_ktp_path,
            'kk' => $account->scan_kk_path,
            'selfie' => $account->selfie_path,
            default => abort(404),
        };
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path));
    }

    public function review(Request $request, ResidentServiceAccount $account): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $account->update([
            'status' => $data['status'],
            'review_note' => $data['review_note'] ?? null,
            'approved_by' => $data['status'] === 'approved' ? $request->user()?->id : null,
            'approved_at' => $data['status'] === 'approved' ? now() : null,
        ]);

        return redirect()
            ->to($request->attributes->get('admin_path').'/pendaftar-layanan-mandiri/'.$account->id)
            ->with('status', $data['status'] === 'approved'
                ? 'Akun disetujui. Warga dapat masuk menggunakan NIK dan PIN.'
                : 'Pendaftaran ditolak.');
    }

    public function editSettings(Request $request): View
    {
        return view('admin.service-settings.edit', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'settings' => ResidentServiceSetting::query()->findOrFail(1),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'registration_open' => ['required', 'boolean'],
        ]);
        ResidentServiceSetting::query()->findOrFail(1)->update([
            'registration_open' => (bool) $data['registration_open'],
        ]);

        return redirect()
            ->to($request->attributes->get('admin_path').'/pengaturan-layanan-mandiri')
            ->with('status', 'Pengaturan pendaftaran Layanan Mandiri berhasil diperbarui.');
    }
}

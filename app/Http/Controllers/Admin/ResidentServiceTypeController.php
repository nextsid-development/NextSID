<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LetterFormat;
use App\Models\ResidentServiceType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ResidentServiceTypeController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.service-types.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'types' => ResidentServiceType::query()
                ->with('letterFormat')
                ->withCount('requests')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request);
    }

    public function store(Request $request): RedirectResponse
    {
        $type = new ResidentServiceType;
        $data = $this->validatedData($request, $type);
        $type->fill($data)->save();

        return redirect()
            ->to($request->attributes->get('admin_path').'/jenis-layanan-surat')
            ->with('status', 'Jenis layanan surat berhasil ditambahkan.');
    }

    public function edit(Request $request, ResidentServiceType $type): View
    {
        return $this->form($request, $type);
    }

    public function update(Request $request, ResidentServiceType $type): RedirectResponse
    {
        $type->update($this->validatedData($request, $type));

        return redirect()
            ->to($request->attributes->get('admin_path').'/jenis-layanan-surat')
            ->with('status', 'Jenis layanan surat berhasil diperbarui.');
    }

    public function destroy(Request $request, ResidentServiceType $type): RedirectResponse
    {
        if ($type->requests()->exists()) {
            throw ValidationException::withMessages([
                'type' => 'Jenis surat tidak dapat dihapus karena sudah memiliki riwayat permohonan. Nonaktifkan jenis surat sebagai gantinya.',
            ]);
        }

        $type->delete();

        return redirect()
            ->to($request->attributes->get('admin_path').'/jenis-layanan-surat')
            ->with('status', 'Jenis layanan surat berhasil dihapus.');
    }

    private function form(Request $request, ?ResidentServiceType $type = null): View
    {
        return view('admin.service-types.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'type' => $type,
            'formats' => LetterFormat::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'requiredDocuments' => implode(PHP_EOL, $type?->required_documents ?? []),
        ]);
    }

    private function validatedData(Request $request, ResidentServiceType $type): array
    {
        $uniqueName = Rule::unique('resident_service_types', 'name');

        if ($type->exists) {
            $uniqueName->ignore($type->id);
        }

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:160',
                $uniqueName,
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'required_documents' => ['nullable', 'string', 'max:4000'],
            'letter_format_id' => ['nullable', 'integer', Rule::exists('letter_formats', 'id')->where('is_active', true)],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ((bool) $data['is_active'] && empty($data['letter_format_id'])) {
            throw ValidationException::withMessages([
                'letter_format_id' => 'Format surat aktif wajib dipilih agar permohonan dapat menghasilkan draf surat resmi.',
            ]);
        }

        $requirements = collect(preg_split('/\r\n|\r|\n/', $data['required_documents'] ?? '') ?: [])
            ->map(fn (string $name): string => trim($name))
            ->filter()
            ->values();

        if ($requirements->count() > 20) {
            throw ValidationException::withMessages([
                'required_documents' => 'Maksimal 20 persyaratan dokumen untuk satu jenis layanan.',
            ]);
        }

        if ($requirements->contains(fn (string $name): bool => Str::length($name) > 100)) {
            throw ValidationException::withMessages([
                'required_documents' => 'Nama setiap persyaratan dokumen maksimal 100 karakter.',
            ]);
        }

        if ($requirements->map(fn (string $name): string => Str::lower($name))->unique()->count() !== $requirements->count()) {
            throw ValidationException::withMessages([
                'required_documents' => 'Nama persyaratan dokumen tidak boleh duplikat.',
            ]);
        }

        return [
            'name' => trim($data['name']),
            'description' => isset($data['description']) ? trim($data['description']) : null,
            'required_documents' => $requirements->all(),
            'letter_format_id' => $data['letter_format_id'] ?? null,
            'sort_order' => $data['sort_order'],
            'is_active' => (bool) $data['is_active'],
        ];
    }
}

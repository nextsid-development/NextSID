<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LetterFormat;
use App\Services\ArticleHtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class LetterFormatController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.letter-formats.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'formats' => LetterFormat::query()
                ->withCount(['serviceTypes', 'letters'])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(25),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new LetterFormat);
    }

    public function store(Request $request, ArticleHtmlSanitizer $sanitizer): RedirectResponse
    {
        $data = $this->validatedData($request, null, $sanitizer);
        $format = new LetterFormat;
        $format->fill($data);
        $this->storeGarudaLogo($request, $format);

        try {
            $format->save();
        } catch (Throwable $exception) {
            if ($format->garuda_logo_path !== null && ! Storage::disk('public')->delete($format->garuda_logo_path)) {
                throw new RuntimeException('Logo Garuda gagal dibersihkan setelah format surat tidak tersimpan.', 0, $exception);
            }

            throw $exception;
        }

        return redirect()
            ->to($request->attributes->get('admin_path').'/pengaturan-surat')
            ->with('status', 'Format surat berhasil ditambahkan.');
    }

    public function edit(Request $request, LetterFormat $format): View
    {
        return $this->form($request, $format);
    }

    public function update(
        Request $request,
        LetterFormat $format,
        ArticleHtmlSanitizer $sanitizer,
    ): RedirectResponse {
        $data = $this->validatedData($request, $format, $sanitizer);
        $oldLogoPath = $format->garuda_logo_path;
        $format->fill($data);
        if ($data['logo_source'] === 'village' && $request->file('garuda_logo') === null) {
            $format->garuda_logo_path = null;
        }
        $this->storeGarudaLogo($request, $format);

        try {
            $format->save();
        } catch (Throwable $exception) {
            if ($format->garuda_logo_path !== $oldLogoPath && $format->garuda_logo_path !== null) {
                if (! Storage::disk('public')->delete($format->garuda_logo_path)) {
                    throw new RuntimeException('Logo Garuda gagal dibersihkan setelah perubahan format dibatalkan.', 0, $exception);
                }
            }

            throw $exception;
        }

        if ($oldLogoPath !== null && $oldLogoPath !== $format->garuda_logo_path && ! Storage::disk('public')->delete($oldLogoPath)) {
            throw new RuntimeException('Logo Garuda lama gagal dihapus setelah format surat diperbarui.');
        }

        return redirect()
            ->to($request->attributes->get('admin_path').'/pengaturan-surat')
            ->with('status', 'Format surat berhasil diperbarui.');
    }

    private function form(Request $request, LetterFormat $format): View
    {
        return view('admin.letter-formats.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'format' => $format,
            'formFields' => collect($format->form_fields ?? [])
                ->map(fn (array $field): string => implode('|', [
                    $field['key'],
                    $field['label'],
                    $field['type'] ?? 'text',
                    ($field['required'] ?? false) ? 'required' : 'optional',
                ]))
                ->implode(PHP_EOL),
        ]);
    }

    private function validatedData(
        Request $request,
        ?LetterFormat $format,
        ArticleHtmlSanitizer $sanitizer,
    ): array {
        $slug = Str::slug((string) ($request->input('slug') ?: $request->input('name')));
        $request->merge(['slug' => $slug]);
        $uniqueSlug = Rule::unique('letter_formats', 'slug');
        if ($format?->exists) {
            $uniqueSlug->ignore($format->getKey());
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:180', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $uniqueSlug],
            'kind' => ['required', Rule::in(['standard', 'dinas'])],
            'code' => ['nullable', 'string', 'max:40', 'regex:/\A[A-Za-z0-9.\/-]*\z/'],
            'number_format' => ['required', 'string', 'max:100'],
            'logo_source' => ['required', Rule::in(['village', 'garuda'])],
            'garuda_logo' => [
                Rule::requiredIf($request->input('logo_source') === 'garuda' && $format?->garuda_logo_path === null),
                'nullable',
                'image',
                'mimes:png,jpg,jpeg',
                'max:2048',
            ],
            'form_fields' => ['nullable', 'string', 'max:10000'],
            'template' => ['required', 'string', 'max:400000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($data['logo_source'] === 'garuda' && $format?->garuda_logo_path === null && $request->file('garuda_logo') === null) {
            throw ValidationException::withMessages([
                'garuda_logo' => 'Unggah berkas lambang Garuda resmi untuk format yang menggunakan logo Garuda.',
            ]);
        }

        $fields = $this->parseFields($data['form_fields'] ?? '');
        preg_match_all('/\[([a-z_]+)(?:,(\d+))?\]/i', trim($data['number_format']), $numberTokens, PREG_SET_ORDER);
        $allowedNumberTokens = ['kode_surat', 'nomor', 'kode_desa', 'bulan_romawi', 'tahun'];
        $unknownNumberTokens = array_values(array_filter(
            array_column($numberTokens, 1),
            fn (string $token): bool => ! in_array(strtolower($token), $allowedNumberTokens, true),
        ));
        if ($unknownNumberTokens !== [] || ! preg_match('/\[nomor(?:,\d+)?\]/i', trim($data['number_format']))) {
            throw ValidationException::withMessages([
                'number_format' => $unknownNumberTokens !== []
                    ? 'Token penomoran tidak dikenal: '.implode(', ', array_unique($unknownNumberTokens)).'.'
                    : 'Pola nomor harus memuat token [nomor] agar setiap surat memiliki nomor urut.',
            ]);
        }
        foreach ($numberTokens as $numberToken) {
            if (isset($numberToken[2]) && ((int) $numberToken[2] < 1 || (int) $numberToken[2] > 10)) {
                throw ValidationException::withMessages([
                    'number_format' => 'Lebar nol di depan pada token [nomor,n] harus antara 1 dan 10.',
                ]);
            }
        }

        $template = $sanitizer->sanitize($data['template']);
        if (trim(strip_tags($template)) === '') {
            throw ValidationException::withMessages([
                'template' => 'Isi template harus memiliki teks yang dapat ditampilkan.',
            ]);
        }
        preg_match_all('/\{\{\s*([a-z][a-z0-9_]*)\s*\}\}/', $template, $templateTokens);
        $unknownTokens = array_values(array_diff(
            $templateTokens[1] ?? [],
            [...LetterFormat::TEMPLATE_FIELDS, ...array_column($fields, 'key')],
        ));
        if ($unknownTokens !== []) {
            throw ValidationException::withMessages([
                'template' => 'Token template tidak dikenal: '.implode(', ', array_unique($unknownTokens)).'.',
            ]);
        }

        return [
            'name' => trim($data['name']),
            'slug' => $slug,
            'kind' => $data['kind'],
            'code' => filled($data['code'] ?? null) ? strtoupper(trim($data['code'])) : null,
            'number_format' => trim($data['number_format']),
            'logo_source' => $data['logo_source'],
            'form_fields' => $fields,
            'template' => $template,
            'sort_order' => $data['sort_order'],
            'is_active' => (bool) $data['is_active'],
        ];
    }

    private function parseFields(string $input): array
    {
        $fields = [];
        $keys = [];

        foreach (preg_split('/\r\n|\r|\n/', $input) ?: [] as $line) {
            if (trim($line) === '') {
                continue;
            }

            $parts = array_map('trim', explode('|', $line));
            if (count($parts) !== 4) {
                throw ValidationException::withMessages([
                    'form_fields' => 'Setiap kolom harus ditulis: kunci|label|text atau textarea|required atau optional.',
                ]);
            }

            [$key, $label, $type, $required] = $parts;
            if (
                preg_match('/\A[a-z][a-z0-9_]{0,39}\z/', $key) !== 1
                || $label === ''
                || Str::length($label) > 100
                || ! in_array($type, ['text', 'textarea', 'date', 'number'], true)
                || ! in_array($required, ['required', 'optional'], true)
                || in_array($key, LetterFormat::TEMPLATE_FIELDS, true)
                || in_array($key, $keys, true)
            ) {
                throw ValidationException::withMessages([
                    'form_fields' => 'Ada kolom yang tidak valid atau kunci kolom yang duplikat.',
                ]);
            }

            $keys[] = $key;
            $fields[] = [
                'key' => $key,
                'label' => $label,
                'type' => $type,
                'required' => $required === 'required',
            ];
        }

        if (count($fields) > 30) {
            throw ValidationException::withMessages([
                'form_fields' => 'Maksimal 30 kolom isian tambahan per format surat.',
            ]);
        }

        return $fields;
    }

    private function storeGarudaLogo(Request $request, LetterFormat $format): void
    {
        $file = $request->file('garuda_logo');
        if ($file === null) {
            return;
        }

        $villageSlug = $request->attributes->get('village')['slug'] ?? null;
        if (! is_string($villageSlug) || preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $villageSlug) !== 1) {
            throw new RuntimeException('Identitas tenant tidak tersedia; logo Garuda tidak dapat disimpan dengan aman.');
        }

        $path = $file->storePublicly('letter-formats/'.$villageSlug.'/'.$format->slug, 'public');
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Lambang Garuda gagal disimpan.');
        }

        $format->garuda_logo_path = $path;
    }
}

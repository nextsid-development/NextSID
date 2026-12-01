<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegionController extends Controller
{
    private const LEVELS = ['dusun', 'rw', 'rt'];

    public function index(Request $request): View
    {
        $level = $request->query('level', 'dusun');
        $levelLabels = $this->levelLabels($request);
        abort_unless(is_string($level) && array_key_exists($level, $levelLabels), 404);

        $parent = null;
        if ($level === 'rw') {
            $parentId = $this->queryParentId($request);
            $parent = Region::query()
                ->whereKey($parentId)
                ->where('type', 'dusun')
                ->firstOrFail();
        } elseif ($level === 'rt') {
            $parentId = $this->queryParentId($request);
            $parent = Region::query()
                ->with('parent')
                ->whereKey($parentId)
                ->where('type', 'rw')
                ->firstOrFail();
        } elseif ($request->filled('parent')) {
            abort(404);
        }

        $regions = Region::query()
            ->where('type', $level)
            ->when(
                $parent !== null,
                fn ($query) => $query->where('parent_id', $parent->getKey()),
                fn ($query) => $query->whereNull('parent_id')
            )
            ->withCount(['children', 'families', 'residents'])
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        $childLevel = match ($level) {
            'dusun' => 'rw',
            'rw' => 'rt',
            default => null,
        };
        $parentContext = match ($level) {
            'rw' => $levelLabels['dusun'].' '.$parent->name,
            'rt' => $levelLabels['dusun'].' '.$parent->parent?->name.' / RW '.$parent->name,
            default => null,
        };
        $emptyMessage = match ($level) {
            'rw' => $levelLabels['dusun'].' '.$parent->name.' belum memiliki RW.',
            'rt' => 'RW '.$parent->name.' belum memiliki RT.',
            default => 'Belum ada data '.$levelLabels['dusun'].'. Mulai dengan menambahkan '.$levelLabels['dusun'].'.',
        };
        $backUrl = match ($level) {
            'rw' => $this->listingUrl($request, 'dusun', null),
            'rt' => $this->listingUrl($request, 'rw', $parent->parent_id),
            default => null,
        };

        return view('admin.regions.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'regions' => $regions,
            'level' => $level,
            'levelLabel' => $levelLabels[$level],
            'levelLabels' => $levelLabels,
            'childLevel' => $childLevel,
            'childLabel' => $childLevel === null ? null : $levelLabels[$childLevel],
            'parent' => $parent,
            'parentContext' => $parentContext,
            'emptyMessage' => $emptyMessage,
            'backUrl' => $backUrl,
            'createUrl' => $request->attributes->get('admin_path').'/wilayah/create?'.http_build_query(array_filter([
                'type' => $level,
                'parent' => $parent?->getKey(),
            ], fn ($value) => $value !== null)),
        ]);
    }

    public function create(Request $request): View
    {
        $type = $request->query('type', 'dusun');
        abort_unless(is_string($type) && in_array($type, self::LEVELS, true), 404);

        $parent = null;
        if ($type === 'dusun') {
            abort_if($request->filled('parent'), 404);
        } else {
            $parentType = $type === 'rw' ? 'dusun' : 'rw';
            $parent = Region::query()
                ->whereKey($this->queryParentId($request))
                ->where('type', $parentType)
                ->firstOrFail();
        }

        $region = new Region([
            'type' => $type,
            'parent_id' => $parent?->getKey(),
        ]);

        return $this->form($request, $region, false, $parent);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        Region::create($data);

        return redirect()
            ->to($this->listingUrl($request, $data['type'], $data['parent_id']))
            ->with('status', 'Wilayah berhasil ditambahkan.');
    }

    public function edit(Request $request, Region $region): View
    {
        $region->load('parent.parent');

        return $this->form($request, $region, true, $region->parent);
    }

    public function update(Request $request, Region $region): RedirectResponse
    {
        $data = $this->validatedData($request, $region);
        $region->update($data);

        return redirect()
            ->to($this->listingUrl($request, $data['type'], $data['parent_id']))
            ->with('status', 'Wilayah berhasil diperbarui.');
    }

    public function destroy(Request $request, Region $region): RedirectResponse
    {
        if ($region->children()->exists() || $region->families()->exists() || $region->residents()->exists()) {
            throw ValidationException::withMessages([
                'region' => 'Wilayah ini masih digunakan oleh wilayah turunan, keluarga, atau penduduk.',
            ]);
        }

        $type = $region->type;
        $parentId = $region->parent_id;
        $region->delete();

        return redirect()
            ->to($this->listingUrl($request, $type, $parentId))
            ->with('status', 'Wilayah berhasil dihapus.');
    }

    private function form(Request $request, Region $region, bool $editing, ?Region $parent): View
    {
        $type = $region->type;
        $adminPath = $request->attributes->get('admin_path');
        $levelLabels = $this->levelLabels($request);
        $levelLabel = $levelLabels[$type];
        $parentContext = match ($type) {
            'rw' => $levelLabels['dusun'].' '.$parent?->name,
            'rt' => $levelLabels['dusun'].' '.$parent?->parent?->name.' / RW '.$parent?->name,
            default => null,
        };

        return view('admin.regions.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $adminPath,
            'region' => $region,
            'editing' => $editing,
            'levelLabel' => $levelLabel,
            'levelLabels' => $levelLabels,
            'formTitle' => ($editing ? 'Ubah ' : 'Tambah ').$levelLabel,
            'parentContext' => $parentContext,
            'backUrl' => $this->listingUrl($request, $type, $region->parent_id),
            'createUrl' => $adminPath.'/wilayah/create?'.http_build_query(array_filter([
                'type' => $type,
                'parent' => $region->parent_id,
            ], fn ($value) => $value !== null)),
            'formAction' => $editing
                ? $adminPath.'/wilayah/'.$region->getKey()
                : $adminPath.'/wilayah',
        ]);
    }

    /**
     * @return array{name: string, type: string, parent_id: int|null}
     */
    private function validatedData(Request $request, ?Region $region = null): array
    {
        $type = $request->input('type');
        $nameRules = ['required', 'string', 'max:'.($type === 'dusun' ? 50 : 4)];

        if (in_array($type, ['rw', 'rt'], true)) {
            $nameRules[] = 'regex:/^[0-9]{3,4}$/';
        }

        $validator = Validator::make($request->all(), [
            'name' => $nameRules,
            'type' => ['required', Rule::in(self::LEVELS)],
            'parent_id' => [
                'nullable',
                'integer',
                'required_if:type,rw,rt',
                Rule::exists('regions', 'id'),
            ],
        ], [
            'name.regex' => $type === 'rw'
                ? 'Nomor RW harus terdiri dari 3 atau 4 angka.'
                : 'Nomor RT harus terdiri dari 3 atau 4 angka.',
            'name.max' => $type === 'dusun'
                ? 'Nama '.$this->levelLabels($request)['dusun'].' tidak boleh lebih dari 50 karakter.'
                : 'RW dan RT tidak boleh lebih dari 4 angka.',
            'parent_id.required_if' => 'Pilih wilayah induk yang sesuai.',
        ]);

        $validator->after(function ($validator) use ($request, $region, $type): void {
            if (! is_string($type) || ! in_array($type, self::LEVELS, true)) {
                return;
            }

            $parentId = $request->input('parent_id');
            $parentId = $parentId === '' || $parentId === null ? null : (int) $parentId;
            $expectedParentType = match ($type) {
                'rw' => 'dusun',
                'rt' => 'rw',
                default => null,
            };

            if ($expectedParentType === null && $parentId !== null) {
                $validator->errors()->add('parent_id', $this->levelLabels($request)['dusun'].' tidak memiliki wilayah induk.');
            } elseif ($expectedParentType !== null && $parentId !== null) {
                $parentExists = Region::query()
                    ->whereKey($parentId)
                    ->where('type', $expectedParentType)
                    ->exists();

                if (! $parentExists) {
                    $validator->errors()->add('parent_id', 'Pilih wilayah induk dengan tingkat yang sesuai.');
                }
            }

            if ($region !== null && (
                $type !== $region->type
                || $parentId !== ($region->parent_id === null ? null : (int) $region->parent_id)
            )) {
                $validator->errors()->add('type', 'Tingkat dan induk wilayah tidak dapat diubah saat mengedit data.');
            }

            $name = trim((string) $request->input('name'));
            if ($name !== '' && ! $validator->errors()->has('name')) {
                $siblings = Region::query()
                    ->where('type', $type)
                    ->when(
                        $parentId === null,
                        fn ($query) => $query->whereNull('parent_id'),
                        fn ($query) => $query->where('parent_id', $parentId)
                    )
                    ->when($region !== null, fn ($query) => $query->whereKeyNot($region->getKey()))
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                    ->exists();

                if ($siblings) {
                    $validator->errors()->add('name', 'Nama wilayah dengan tingkat dan wilayah induk ini sudah digunakan.');
                }
            }
        });

        $data = $validator->validate();
        $data['name'] = trim($data['name']);
        $data['parent_id'] = in_array($data['type'], ['rw', 'rt'], true)
            ? (int) $data['parent_id']
            : null;

        return $data;
    }

    private function listingUrl(Request $request, string $type, ?int $parentId): string
    {
        $path = $request->attributes->get('admin_path').'/wilayah';

        if ($type === 'dusun' || $parentId === null) {
            return $path;
        }

        return $path.'?'.http_build_query([
            'level' => $type,
            'parent' => $parentId,
        ]);
    }

    private function queryParentId(Request $request): int
    {
        $parentId = $request->query('parent');
        abort_unless(is_string($parentId) && ctype_digit($parentId), 404);

        return (int) $parentId;
    }

    /**
     * @return array{dusun: string, rw: string, rt: string}
     */
    private function levelLabels(Request $request): array
    {
        return [
            'dusun' => trim((string) $request->attributes->get('village')['subdivision_term']) ?: 'Dusun',
            'rw' => 'RW',
            'rt' => 'RT',
        ];
    }
}

@extends('layouts.admin')

@section('title', $editing ? 'Ubah keluarga' : 'Tambah keluarga')
@section('heading', $editing ? 'Ubah data keluarga' : 'Tambah data keluarga')

@section('content')
    <form class="card" method="POST" action="{{ $editing ? $adminPath.'/keluarga/'.$family->id : $adminPath.'/keluarga' }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        <div class="card-header">
            <h2 class="card-title">Informasi kartu keluarga</h2>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label required" for="kk_number">Nomor KK</label>
                    <input class="form-control @error('kk_number') is-invalid @enderror" id="kk_number" name="kk_number" inputmode="numeric" pattern="[0-9]{16}" minlength="16" maxlength="16" value="{{ old('kk_number', $family->kk_number) }}" required>
                    @error('kk_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="region_id">RT</label>
                    <select class="form-select @error('region_id') is-invalid @enderror" id="region_id" name="region_id">
                        <option value="">Pilih RT (opsional)</option>
                        @foreach ($regions as $region)
                            <option value="{{ $region->id }}" @selected((string) old('region_id', $family->region_id) === (string) $region->id)>
                                {{ $region->parent?->parent?->name }} / RW {{ $region->parent?->name }} / RT {{ $region->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('region_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if ($regions->isEmpty())
                        <small class="form-hint">Tambahkan Dusun, RW, dan RT terlebih dahulu pada menu Wilayah Administratif.</small>
                    @endif
                </div>
                <div class="col-12">
                    <label class="form-label" for="address">Alamat</label>
                    <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="3" maxlength="2000">{{ old('address', $family->address) }}</textarea>
                    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between">
            <a class="btn btn-outline-secondary" href="{{ $adminPath }}/keluarga">Kembali</a>
            <button class="btn btn-primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan data' }}</button>
        </div>
    </form>
@endsection

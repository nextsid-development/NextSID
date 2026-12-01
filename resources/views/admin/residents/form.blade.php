@extends('layouts.admin')

@section('title', $editing ? 'Ubah penduduk' : 'Tambah penduduk')
@section('heading', $editing ? 'Ubah data penduduk' : 'Tambah data penduduk')

@section('content')
    <form class="card" method="POST" action="{{ $editing ? $adminPath.'/penduduk/'.$resident->id : $adminPath.'/penduduk' }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        @if ($returnToFamily)
            <input type="hidden" name="return_to_family" value="{{ $returnToFamily->id }}">
        @endif
        <div class="card-header">
            <h2 class="card-title">Identitas penduduk</h2>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label required" for="name">Nama lengkap</label>
                    <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $resident->name) }}" maxlength="255" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="nik">NIK</label>
                    <input class="form-control @error('nik') is-invalid @enderror" id="nik" name="nik" inputmode="numeric" pattern="[0-9]{16}" minlength="16" maxlength="16" value="{{ old('nik', $resident->nik) }}" required>
                    @error('nik')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="family_kk_number">Tautkan ke keluarga (nomor KK)</label>
                    <input class="form-control @error('family_kk_number') is-invalid @enderror" id="family_kk_number" name="family_kk_number" inputmode="numeric" pattern="[0-9]{16}" minlength="16" maxlength="16" value="{{ old('family_kk_number', $returnToFamily?->kk_number ?? $resident->family?->kk_number) }}">
                    @error('family_kk_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <small class="form-hint">Masukkan nomor KK yang sudah terdaftar pada Data keluarga.@unless ($isDusunHead) <a href="{{ $adminPath }}/keluarga" target="_blank" rel="noopener">Cari data keluarga</a>.@endunless Nomor KK lama tetap tersimpan jika keluarga belum ditautkan.</small>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="family_relationship">Hubungan dalam keluarga</label>
                    <select class="form-select @error('family_relationship') is-invalid @enderror" id="family_relationship" name="family_relationship">
                        <option value="">Pilih hubungan</option>
                        @foreach (['kepala_keluarga' => 'Kepala keluarga', 'suami' => 'Suami', 'istri' => 'Istri', 'anak' => 'Anak', 'orang_tua' => 'Orang tua', 'lainnya' => 'Lainnya'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('family_relationship', $resident->family_relationship) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('family_relationship')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="kk_number">Nomor KK (belum dikelompokkan)</label>
                    <input class="form-control @error('kk_number') is-invalid @enderror" id="kk_number" name="kk_number" inputmode="numeric" pattern="[0-9]{16}" minlength="16" maxlength="16" value="{{ old('kk_number', $resident->kk_number) }}">
                    @error('kk_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="gender">Jenis kelamin</label>
                    <select class="form-select @error('gender') is-invalid @enderror" id="gender" name="gender" required>
                        <option value="">Pilih jenis kelamin</option>
                        <option value="L" @selected(old('gender', $resident->gender) === 'L')>Laki-laki</option>
                        <option value="P" @selected(old('gender', $resident->gender) === 'P')>Perempuan</option>
                    </select>
                    @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="birth_date">Tanggal lahir</label>
                    <input class="form-control @error('birth_date') is-invalid @enderror" id="birth_date" name="birth_date" type="date" max="{{ now()->toDateString() }}" value="{{ old('birth_date', $resident->birth_date?->format('Y-m-d')) }}">
                    @error('birth_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label{{ $isDusunHead ? ' required' : '' }}" for="region_id">Wilayah administratif (RT)</label>
                    <select class="form-select @error('region_id') is-invalid @enderror" id="region_id" name="region_id" @required($isDusunHead)>
                        <option value="">Pilih RT{{ $isDusunHead ? '' : ' (opsional)' }}</option>
                        @foreach ($regions as $region)
                            <option value="{{ $region->id }}" @selected((string) old('region_id', $selectedRegionId) === (string) $region->id)>
                                Dusun {{ $region->parent?->parent?->name }} / RW {{ $region->parent?->name }} / RT {{ $region->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('region_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <small class="form-hint">Pilih RT dari struktur Wilayah Administratif. Nama Dusun, RW, dan RT akan diselaraskan otomatis untuk ekspor OpenSID.</small>
                    <input type="hidden" name="dusun" value="{{ old('dusun', $resident->dusun) }}">
                    <input type="hidden" name="rw" value="{{ old('rw', $resident->rw) }}">
                    <input type="hidden" name="rt" value="{{ old('rt', $resident->rt) }}">
                    @if ($regions->isEmpty())
                        <small class="form-hint">Belum ada RT. Tambahkan Dusun, RW, dan RT terlebih dahulu pada menu Wilayah Administratif.</small>
                    @endif
                </div>
                <div class="col-12">
                    <label class="form-label" for="address">Alamat penduduk</label>
                    <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="3" maxlength="2000">{{ old('address', $resident->address) }}</textarea>
                    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <small class="form-hint">Jika terhubung ke KK, ekspor OpenSID menggunakan alamat pada Data keluarga. Kolom ini menjadi alamat cadangan jika penduduk belum masuk ke KK.</small>
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="status">Status</label>
                    <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                        <option value="active" @selected(old('status', $resident->status ?? 'active') === 'active')>Aktif</option>
                        <option value="inactive" @selected(old('status', $resident->status ?? 'active') === 'inactive')>Tidak aktif</option>
                    </select>
                    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between">
            <a class="btn btn-outline-secondary" href="{{ $returnToFamily ? $adminPath.'/keluarga/'.$returnToFamily->id : $adminPath.'/penduduk' }}">Kembali</a>
            <button class="btn btn-primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan data' }}</button>
        </div>
    </form>
@endsection

@extends('layouts.admin')

@section('title', $editing ? 'Ubah perangkat desa' : 'Tambah perangkat desa')
@section('heading', $editing ? 'Ubah perangkat desa' : 'Tambah perangkat desa')

@section('content')
    <form class="card" method="POST" enctype="multipart/form-data" action="{{ $editing ? $adminPath.'/pemerintahan-desa/'.$official->id : $adminPath.'/pemerintahan-desa' }}" data-village-official-form>
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        <div class="card-header">
            <h2 class="card-title">Informasi perangkat desa</h2>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Asal perangkat</label>
                    <div class="form-selectgroup">
                        <label class="form-selectgroup-item">
                            <input class="form-selectgroup-input" type="radio" name="person_source" value="resident" @checked($personSource === 'resident')>
                            <span class="form-selectgroup-label">Penduduk desa</span>
                        </label>
                        <label class="form-selectgroup-item">
                            <input class="form-selectgroup-input" type="radio" name="person_source" value="external" @checked($personSource === 'external')>
                            <span class="form-selectgroup-label">Tidak terdata sebagai penduduk</span>
                        </label>
                    </div>
                    @error('person_source') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>

                <section class="col-12" data-resident-fields @if ($personSource !== 'resident') hidden @endif>
                    <label class="form-label required" for="resident-search">NIK / Nama Penduduk</label>
                    <div data-resident-selector data-search-url="{{ $adminPath }}/penduduk/cari" @if ($editing) data-official-id="{{ $official->id }}" @endif>
                        <input class="form-control" id="resident-search" type="search" value="{{ old('resident_query') }}" placeholder="Ketik NIK atau nama penduduk" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="resident-search-results" aria-describedby="resident-search-hint">
                        <input type="hidden" name="resident_id" value="{{ old('resident_id', $selectedResident?->id) }}" data-resident-id>
                        <div class="list-group mt-1" id="resident-search-results" role="listbox" data-resident-results hidden></div>
                        <div class="form-hint" id="resident-search-hint">Ketik minimal 2 karakter untuk mencari berdasarkan NIK atau nama.</div>
                        @error('resident_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        <div class="alert alert-info py-2 mt-2 mb-0" data-selected-resident @if (! $selectedResident) hidden @endif aria-live="polite">
                            <span>Dipilih: <strong data-selected-resident-label>{{ $selectedResident ? $selectedResident->nik.' - '.$selectedResident->name : '' }}</strong></span>
                            <button class="btn btn-sm btn-outline-secondary ms-2" type="button" data-clear-resident>Ganti pilihan</button>
                        </div>
                    </div>
                </section>

                <section class="col-12" data-external-fields @if ($personSource !== 'external') hidden @endif>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label required" for="name">Nama lengkap</label>
                            <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $official->display_name) }}" maxlength="150" @required($personSource === 'external')>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="nik">NIK</label>
                            <input class="form-control @error('nik') is-invalid @enderror" id="nik" name="nik" inputmode="numeric" value="{{ old('nik', $official->display_nik) }}" maxlength="16" minlength="16" pattern="[0-9]{16}">
                            @error('nik') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </section>

                <div class="col-md-6">
                    <label class="form-label required" for="position">Jabatan</label>
                    <input class="form-control @error('position') is-invalid @enderror" id="position" name="position" value="{{ old('position', $official->position) }}" maxlength="100" required>
                    @error('position') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="nip">NIP</label>
                    <input class="form-control @error('nip') is-invalid @enderror" id="nip" name="nip" value="{{ old('nip', $official->nip) }}" maxlength="30">
                    @error('nip') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="phone">Nomor telepon</label>
                    <input class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" type="tel" value="{{ old('phone', $official->phone) }}" maxlength="30">
                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $official->email) }}" maxlength="100">
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="photo">Foto aparatur</label>
                    <input class="form-control @error('photo') is-invalid @enderror" id="photo" name="photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                    <div class="form-hint">Format JPG, PNG, atau WebP, maksimal 3 MB.</div>
                    @error('photo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    @if ($editing && $official->photo_path)
                        <div class="d-flex align-items-center gap-3 mt-2">
                            <img src="{{ asset('storage/'.$official->photo_path) }}" alt="Foto {{ $official->display_name }}" width="64" height="64" class="rounded object-fit-cover">
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="remove_photo" value="1">
                                <span class="form-check-label">Hapus foto saat disimpan</span>
                            </label>
                        </div>
                    @endif
                </div>
                <div class="col-md-3">
                    <label class="form-label required" for="sort_order">Urutan tampil</label>
                    <input class="form-control @error('sort_order') is-invalid @enderror" id="sort_order" name="sort_order" type="number" min="0" max="9999" value="{{ old('sort_order', $official->sort_order ?? 0) }}" required>
                    @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label required" for="is_active">Tampilan portal</label>
                    <select class="form-select @error('is_active') is-invalid @enderror" id="is_active" name="is_active" required>
                        <option value="1" @selected((bool) old('is_active', $official->is_active ?? true))>Ditampilkan</option>
                        <option value="0" @selected(! (bool) old('is_active', $official->is_active ?? true))>Disembunyikan</option>
                    </select>
                    @error('is_active') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between">
            <a class="btn btn-outline-secondary" href="{{ $adminPath }}/pemerintahan-desa">Kembali</a>
            <button class="btn btn-primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan perangkat' }}</button>
        </div>
    </form>
@endsection

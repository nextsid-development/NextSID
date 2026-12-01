@extends('layouts.admin')

@section('title', $editing ? 'Ubah data APBDes' : 'Tambah data APBDes')
@section('heading', $editing ? 'Ubah data APBDes' : 'Tambah data APBDes')

@section('content')
    <form class="card" method="POST" action="{{ $editing ? $adminPath.'/apbdes/'.$record->id : $adminPath.'/apbdes' }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        <div class="card-header"><h2 class="card-title">Informasi tahun anggaran</h2></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label required" for="finance-year">Tahun anggaran</label>
                    <input class="form-control @error('year') is-invalid @enderror" id="finance-year" name="year" type="number" min="2000" max="2100" value="{{ old('year', data_get($record->metadata, 'year', now()->year)) }}" required>
                    @error('year') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="finance-category">Kelompok APBDes</label>
                    <select class="form-select @error('category') is-invalid @enderror" id="finance-category" name="category" required>
                        @foreach (['Pendapatan', 'Belanja', 'Pembiayaan'] as $category)
                            <option value="{{ $category }}" @selected(old('category', data_get($record->metadata, 'category', 'Pendapatan')) === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                    @error('category') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="finance-budget">Anggaran (Rp)</label>
                    <input class="form-control @error('budget') is-invalid @enderror" id="finance-budget" name="budget" type="number" min="0" step="1" value="{{ old('budget', data_get($record->metadata, 'budget', 0)) }}" required>
                    @error('budget') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="finance-realization">Realisasi (Rp)</label>
                    <input class="form-control @error('realization') is-invalid @enderror" id="finance-realization" name="realization" type="number" min="0" step="1" value="{{ old('realization', data_get($record->metadata, 'realization', 0)) }}" required>
                    @error('realization') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <label class="form-label" for="finance-description">Keterangan</label>
                    <textarea class="form-control @error('description') is-invalid @enderror" id="finance-description" name="description" rows="3" maxlength="5000">{{ old('description', $record->description) }}</textarea>
                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="finance-active">Status portal</label>
                    <select class="form-select @error('is_active') is-invalid @enderror" id="finance-active" name="is_active" required>
                        <option value="1" @selected((bool) old('is_active', $record->is_active ?? true))>Ditampilkan</option>
                        <option value="0" @selected(! (bool) old('is_active', $record->is_active ?? true))>Disembunyikan</option>
                    </select>
                    @error('is_active') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between">
            <a class="btn btn-outline-secondary" href="{{ $adminPath }}/apbdes">Kembali</a>
            <button class="btn btn-primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan APBDes' }}</button>
        </div>
    </form>
@endsection

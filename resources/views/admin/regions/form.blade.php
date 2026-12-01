@extends('layouts.admin')

@section('title', $formTitle)
@section('heading', $formTitle)

@section('content')
    <form class="card" method="POST" action="{{ $formAction }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        <input type="hidden" name="type" value="{{ old('type', $region->type) }}">
        <input type="hidden" name="parent_id" value="{{ old('parent_id', $region->parent_id ?? '') }}">
        <div class="card-header">
            <h2 class="card-title">Informasi {{ $levelLabel }}</h2>
        </div>
        <div class="card-body">
            @if ($parentContext)
                <div class="alert alert-info py-2">
                    {{ $levelLabel }} ini berada di bawah <strong>{{ $parentContext }}</strong>.
                </div>
            @elseif ($region->type === 'dusun')
                <p class="text-secondary">{{ $levelLabels['dusun'] }} adalah tingkat wilayah pertama. RW dan RT ditambahkan dari daftar wilayah turunannya.</p>
            @endif
            @error('parent_id')
                <div class="alert alert-danger" role="alert">{{ $message }}</div>
            @enderror
            @error('type')
                <div class="alert alert-danger" role="alert">{{ $message }}</div>
            @enderror
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label required" for="name">
                        @if ($region->type === 'dusun')
                            Nama {{ $levelLabels['dusun'] }}
                        @else
                            Nomor {{ $levelLabel }}
                        @endif
                    </label>
                    <input
                        class="form-control @error('name') is-invalid @enderror"
                        id="name"
                        name="name"
                        value="{{ old('name', $region->name) }}"
                        maxlength="{{ $region->type === 'dusun' ? 50 : 4 }}"
                        @if ($region->type !== 'dusun')
                            inputmode="numeric"
                            pattern="[0-9]{3,4}"
                            placeholder="Contoh: 001 atau 0001"
                        @else
                            placeholder="Contoh: Pasawahan"
                        @endif
                        required
                    >
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    @if ($region->type !== 'dusun')
                        <small class="form-hint">Gunakan 3 atau 4 angka. Nol di depan tetap disimpan.</small>
                    @else
                        <small class="form-hint">Nama {{ $levelLabels['dusun'] }} dapat menggunakan huruf, angka, dan spasi.</small>
                    @endif
                </div>
                <div class="col-md-6">
                    <label class="form-label">Tingkat wilayah</label>
                    <div class="form-control-plaintext">{{ $levelLabel }}</div>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between">
            <a class="btn btn-outline-secondary" href="{{ $backUrl }}">Kembali</a>
            <button class="btn btn-primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan '.$levelLabel }}</button>
        </div>
    </form>
@endsection

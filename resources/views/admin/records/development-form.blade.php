@extends('layouts.admin')

@php
    $metadata = is_array($record->metadata) ? $record->metadata : [];
    $sourceOptions = [
        'Pendapatan Asli Desa (PAD)',
        'Pendapatan Transfer (Dana Desa)',
        'Pendapatan Transfer (Bagian dari Hasil Pajak dan Retribusi Daerah Kabupaten/Kota)',
        'Pendapatan Transfer (Alokasi Dana Desa)',
        'Pendapatan Transfer (Bantuan Keuangan dari APBD Provinsi)',
        'Pendapatan Transfer (Bantuan Keuangan APBD Kabupaten/Kota)',
        'Pendapatan Lain',
    ];
    $durationUnits = [1 => 'Hari', 2 => 'Minggu', 3 => 'Bulan', 4 => 'Tahun'];
    $documentation = array_values($metadata['dokumentasi'] ?? []);
    $selectedSources = old('sumber_dana', $metadata['sumber_dana'] ?? []);
    $selectedSources = is_array($selectedSources) ? $selectedSources : [$selectedSources];
@endphp

@section('title', $editing ? 'Ubah pembangunan desa' : 'Tambah pembangunan desa')
@section('heading', $editing ? 'Ubah kegiatan pembangunan' : 'Tambah kegiatan pembangunan')

@section('content')
    <form class="nextsid-development-admin-form" method="POST" enctype="multipart/form-data" action="{{ $editing ? $adminPath.'/bumindes-kegiatan-pembangunan/'.$record->id : $adminPath.'/bumindes-kegiatan-pembangunan' }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <section class="card mb-3">
            <div class="card-header"><h2 class="card-title">Informasi kegiatan</h2></div>
            <div class="card-body row g-3">
                <div class="col-md-8">
                    <label class="form-label required" for="development-title">Nama kegiatan</label>
                    <input class="form-control @error('title') is-invalid @enderror" id="development-title" name="title" value="{{ old('title', $record->title) }}" maxlength="255" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-2">
                    <label class="form-label required" for="development-year">Tahun anggaran</label>
                    <input class="form-control @error('tahun_anggaran') is-invalid @enderror" id="development-year" name="tahun_anggaran" type="number" min="1900" max="2100" value="{{ old('tahun_anggaran', $metadata['tahun_anggaran'] ?? now()->year) }}" required>
                    @error('tahun_anggaran')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="development-code">Kode</label>
                    <input class="form-control @error('code') is-invalid @enderror" id="development-code" name="code" value="{{ old('code', $record->code) }}" maxlength="100">
                    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="development-location">Lokasi</label>
                    <input class="form-control @error('lokasi') is-invalid @enderror" id="development-location" name="lokasi" value="{{ old('lokasi', $metadata['lokasi'] ?? '') }}" maxlength="1000" placeholder="Dusun, RT/RW, atau lokasi kegiatan">
                    @error('lokasi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="development-lat">Latitude</label>
                    <input class="form-control @error('lat') is-invalid @enderror" id="development-lat" name="lat" type="number" step="any" min="-90" max="90" value="{{ old('lat', $metadata['lat'] ?? '') }}">
                    @error('lat')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="development-lng">Longitude</label>
                    <input class="form-control @error('lng') is-invalid @enderror" id="development-lng" name="lng" type="number" step="any" min="-180" max="180" value="{{ old('lng', $metadata['lng'] ?? '') }}">
                    @error('lng')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label" for="development-description">Keterangan kegiatan</label>
                    <textarea class="form-control @error('keterangan') is-invalid @enderror" id="development-description" name="keterangan" rows="4" maxlength="5000">{{ old('keterangan', $record->description) }}</textarea>
                    @error('keterangan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </section>

        <section class="card mb-3">
            <div class="card-header"><h2 class="card-title">Volume, pelaksana, dan manfaat</h2></div>
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="development-volume">Volume</label>
                    <input class="form-control @error('volume') is-invalid @enderror" id="development-volume" name="volume" value="{{ old('volume', $metadata['volume'] ?? '') }}" maxlength="100" placeholder="Contoh: 120 meter">
                    @error('volume')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="development-executor">Pelaksana kegiatan</label>
                    <input class="form-control @error('pelaksana_kegiatan') is-invalid @enderror" id="development-executor" name="pelaksana_kegiatan" value="{{ old('pelaksana_kegiatan', $metadata['pelaksana_kegiatan'] ?? '') }}" maxlength="255">
                    @error('pelaksana_kegiatan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="development-duration">Waktu pelaksanaan</label>
                    <input class="form-control @error('waktu') is-invalid @enderror" id="development-duration" name="waktu" type="number" min="0" max="9999" value="{{ old('waktu', $metadata['waktu'] ?? '') }}">
                    @error('waktu')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-2">
                    <label class="form-label required" for="development-duration-unit">Satuan waktu</label>
                    <select class="form-select @error('satuan_waktu') is-invalid @enderror" id="development-duration-unit" name="satuan_waktu" required>
                        @foreach ($durationUnits as $key => $label)
                            <option value="{{ $key }}" @selected((string) old('satuan_waktu', $metadata['satuan_waktu'] ?? 1) === (string) $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('satuan_waktu')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="development-nature">Sifat proyek</label>
                    <select class="form-select @error('sifat_proyek') is-invalid @enderror" id="development-nature" name="sifat_proyek" required>
                        @foreach (['BARU' => 'Proyek baru', 'LANJUTAN' => 'Proyek lanjutan'] as $key => $label)
                            <option value="{{ $key }}" @selected(old('sifat_proyek', $metadata['sifat_proyek'] ?? 'BARU') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('sifat_proyek')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="development-benefit">Manfaat</label>
                    <textarea class="form-control @error('manfaat') is-invalid @enderror" id="development-benefit" name="manfaat" rows="2" maxlength="5000">{{ old('manfaat', $metadata['manfaat'] ?? '') }}</textarea>
                    @error('manfaat')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </section>

        <section class="card mb-3">
            <div class="card-header"><h2 class="card-title">Sumber dana dan anggaran</h2></div>
            <div class="card-body row g-3">
                <div class="col-12">
                    <label class="form-label" for="development-funding-source">Sumber dana</label>
                    <select class="form-select @error('sumber_dana') is-invalid @enderror" id="development-funding-source" name="sumber_dana[]" multiple size="4">
                        @foreach ($sourceOptions as $option)
                            <option value="{{ $option }}" @selected(in_array($option, $selectedSources, true))>{{ $option }}</option>
                        @endforeach
                    </select>
                    <small class="form-hint">Pilih satu atau beberapa sumber dana.</small>
                    @error('sumber_dana')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    @error('sumber_dana.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                @foreach ([
                    'anggaran' => 'Anggaran (Rp)',
                    'perubahan_anggaran' => 'Perubahan anggaran (Rp)',
                    'realisasi_anggaran' => 'Realisasi anggaran (Rp)',
                    'silpa' => 'Sisa lebih anggaran (Rp)',
                    'sumber_biaya_pemerintah' => 'Dana pemerintah desa (Rp)',
                    'sumber_biaya_provinsi' => 'Dana provinsi (Rp)',
                    'sumber_biaya_kab_kota' => 'Dana kabupaten/kota (Rp)',
                    'sumber_biaya_swadaya' => 'Swadaya masyarakat (Rp)',
                ] as $field => $label)
                    <div class="col-md-3">
                        <label class="form-label" for="development-{{ $field }}">{{ $label }}</label>
                        <input class="form-control @error($field) is-invalid @enderror" id="development-{{ $field }}" name="{{ $field }}" type="number" min="0" step="1" value="{{ old($field, $metadata[$field] ?? 0) }}">
                        @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                @endforeach
            </div>
        </section>

        <section class="card mb-3">
            <div class="card-header"><h2 class="card-title">Foto dan dokumentasi progres</h2></div>
            <div class="card-body row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="development-photo">Foto utama</label>
                    <input class="form-control @error('foto') is-invalid @enderror" id="development-photo" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
                    <small class="form-hint">JPG, PNG, atau WebP, maksimal 10 MB.</small>
                    @error('foto')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if (! empty($metadata['foto']))
                        <div class="mt-2">
                            <img class="nextsid-development-admin-photo" src="{{ asset('storage/'.$metadata['foto']) }}" alt="Foto {{ $record->title }}">
                            <label class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="hapus_foto" value="1">
                                <span class="form-check-label">Hapus foto utama saat menyimpan</span>
                            </label>
                        </div>
                    @endif
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="development-active">Status portal</label>
                    <select class="form-select @error('is_active') is-invalid @enderror" id="development-active" name="is_active" required>
                        <option value="1" @selected((bool) old('is_active', $record->is_active ?? true))>Ditampilkan</option>
                        <option value="0" @selected(! (bool) old('is_active', $record->is_active ?? true))>Disembunyikan</option>
                    </select>
                    @error('is_active')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                @if (count($documentation))
                    <div class="col-12">
                        <h3 class="h4">Dokumentasi tersimpan</h3>
                        <div class="nextsid-development-admin-docs">
                            @foreach ($documentation as $index => $item)
                                <label class="nextsid-development-admin-doc">
                                    <img src="{{ asset('storage/'.($item['gambar'] ?? '')) }}" alt="{{ $item['keterangan'] ?? 'Dokumentasi kegiatan' }}">
                                    <span>
                                        <strong>{{ $item['persentase'] ?? 0 }}%</strong>
                                        <small>{{ $item['keterangan'] ?? 'Dokumentasi kegiatan' }}</small>
                                        <span class="form-check mt-1">
                                            <input class="form-check-input" type="checkbox" name="remove_documentations[]" value="{{ $index }}">
                                            <span class="form-check-label">Hapus</span>
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="col-12">
                    <h3 class="h4">Tambah dokumentasi progres</h3>
                    @for ($index = 0; $index < 3; $index++)
                        <div class="row g-2 align-items-end mb-2">
                            <div class="col-md-6">
                                <label class="form-label" for="development-doc-image-{{ $index }}">Foto dokumentasi {{ $index + 1 }}</label>
                                <input class="form-control @error('new_documentations.'.$index.'.gambar') is-invalid @enderror" id="development-doc-image-{{ $index }}" name="new_documentations[{{ $index }}][gambar]" type="file" accept="image/jpeg,image/png,image/webp">
                                @error('new_documentations.'.$index.'.gambar')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="development-doc-progress-{{ $index }}">Progres (%)</label>
                                <input class="form-control @error('new_documentations.'.$index.'.persentase') is-invalid @enderror" id="development-doc-progress-{{ $index }}" name="new_documentations[{{ $index }}][persentase]" type="number" min="0" max="100">
                                @error('new_documentations.'.$index.'.persentase')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="development-doc-caption-{{ $index }}">Keterangan dokumentasi</label>
                                <input class="form-control @error('new_documentations.'.$index.'.keterangan') is-invalid @enderror" id="development-doc-caption-{{ $index }}" name="new_documentations[{{ $index }}][keterangan]" maxlength="500">
                                @error('new_documentations.'.$index.'.keterangan')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    @endfor
                </div>
                @error('new_documentations')<div class="col-12 text-danger small">{{ $message }}</div>@enderror
                @error('remove_documentations')<div class="col-12 text-danger small">{{ $message }}</div>@enderror
            </div>
        </section>

        <section class="card mb-3">
            <div class="card-body row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="development-order">Urutan tampil</label>
                    <input class="form-control @error('sort_order') is-invalid @enderror" id="development-order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $record->sort_order ?? 0) }}">
                    @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between">
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/bumindes-kegiatan-pembangunan">Kembali</a>
                <button class="btn btn-primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan kegiatan' }}</button>
            </div>
        </section>
    </form>
@endsection

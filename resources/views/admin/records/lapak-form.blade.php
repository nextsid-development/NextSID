@extends('layouts.admin')

@section('title', $editing ? 'Ubah produk lapak' : 'Tambah produk lapak')
@section('heading', $editing ? 'Ubah produk lapak' : 'Tambah produk lapak')

@section('content')
    @php($metadata = is_array($product->metadata) ? $product->metadata : [])

    <form method="POST" action="{{ $editing ? $adminPath.'/lapak/produk/'.$product->id : $adminPath.'/lapak/produk' }}" data-lapak-product-form>
        @csrf
        @if ($editing) @method('PUT') @endif
        <section class="card mb-3">
            <div class="card-header"><h2 class="card-title">Informasi produk</h2></div>
            <div class="card-body row g-3">
                <div class="col-md-8">
                    <label class="form-label" for="lapak-title">Nama produk</label>
                    <input class="form-control @error('title') is-invalid @enderror" id="lapak-title" name="title" value="{{ old('title', $product->title) }}" maxlength="255" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="lapak-category">Kategori</label>
                    <input class="form-control" id="lapak-category" name="category" value="{{ old('category', $metadata['category'] ?? '') }}" maxlength="100" placeholder="Contoh: Makanan">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="lapak-price">Harga (Rp)</label>
                    <input class="form-control" id="lapak-price" name="price" type="number" min="0" step="1" value="{{ old('price', $metadata['price'] ?? '') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="lapak-unit">Satuan</label>
                    <input class="form-control" id="lapak-unit" name="unit" value="{{ old('unit', $metadata['unit'] ?? 'produk') }}" maxlength="50" placeholder="pcs, kg, ikat">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="lapak-image">Path gambar</label>
                    <input class="form-control" id="lapak-image" name="image_path" value="{{ old('image_path', $metadata['image_path'] ?? '') }}" maxlength="500" placeholder="Contoh: lapak/produk.jpg">
                    <small class="form-hint">Gunakan path relatif terhadap penyimpanan publik.</small>
                </div>
                <div class="col-12">
                    <label class="form-label" for="lapak-description">Deskripsi lengkap</label>
                    <textarea class="form-control" id="lapak-description" name="description" rows="5" maxlength="5000">{{ old('description', $product->description) }}</textarea>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="lapak-code">Kode produk</label>
                    <input class="form-control" id="lapak-code" name="code" value="{{ old('code', $product->code) }}" maxlength="100">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="lapak-date">Tanggal</label>
                    <input class="form-control" id="lapak-date" name="record_date" type="date" value="{{ old('record_date', $product->record_date?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="lapak-order">Urutan</label>
                    <input class="form-control" id="lapak-order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $product->sort_order ?? 0) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="lapak-active">Status</label>
                    <select class="form-select" id="lapak-active" name="is_active">
                        <option value="1" @selected((string) old('is_active', (int) ($product->is_active ?? true)) === '1')>Aktif</option>
                        <option value="0" @selected((string) old('is_active', (int) ($product->is_active ?? true)) === '0')>Nonaktif</option>
                    </select>
                </div>
            </div>
        </section>

        <section class="card mb-3">
            <div class="card-header"><h2 class="card-title">Pelapak dan kontak</h2></div>
            <div class="card-body row g-3">
                <div class="col-12">
                    <label class="form-label" for="lapak-resident">Hubungkan dengan data penduduk</label>
                    <div data-lapak-resident-selector data-search-url="{{ $adminPath }}/lapak/produk/penduduk/cari">
                        <input class="form-control" id="lapak-resident" type="search" placeholder="Ketik minimal 2 huruf nama penduduk" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="lapak-resident-results">
                        <input type="hidden" name="resident_id" value="{{ old('resident_id', $selectedResident?->id) }}" data-lapak-resident-id>
                        <div class="list-group mt-1" id="lapak-resident-results" role="listbox" data-lapak-resident-results hidden></div>
                        <div class="alert alert-info py-2 mt-2 mb-0" data-lapak-selected-resident @if (! $selectedResident) hidden @endif aria-live="polite">
                            Dipilih: <strong data-lapak-selected-resident-label>{{ $selectedResident ? $selectedResident->name.' · '.($selectedResident->serviceAccount ? 'Layanan Mandiri' : 'tanpa Layanan Mandiri') : '' }}</strong>
                            <button class="btn btn-sm btn-link p-0 ms-2" type="button" data-lapak-clear-resident>Hapus pilihan</button>
                        </div>
                    </div>
                    @error('resident_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    <small class="form-hint">Relasi ini menghubungkan produk dengan penduduk desa dan status akun Layanan Mandiri. Pencarian hanya menampilkan nama; NIK dan nomor KK tidak ditampilkan.</small>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="lapak-whatsapp">Nomor WhatsApp pelapak</label>
                    <input class="form-control" id="lapak-whatsapp" name="whatsapp" value="{{ old('whatsapp', $metadata['whatsapp'] ?? $metadata['seller_phone'] ?? $metadata['phone'] ?? $metadata['telepon'] ?? '') }}" maxlength="30" inputmode="tel" placeholder="08xx atau 62xx">
                    <small class="form-hint">Kosongkan jika kontak tidak akan ditampilkan.</small>
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="publish_seller_name" value="1" @checked(old('publish_seller_name', $metadata['publish_seller_name'] ?? false))>
                        <span class="form-check-label">Tampilkan nama pelapak yang dihubungkan pada halaman publik</span>
                    </label>
                </div>
            </div>
        </section>

        <section class="card mb-3">
            <div class="card-header"><h2 class="card-title">Lokasi yang ditampilkan</h2></div>
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="lapak-location">Area/alamat umum</label>
                    <input class="form-control" id="lapak-location" name="location" value="{{ old('location', $metadata['location'] ?? '') }}" maxlength="255" placeholder="Contoh: Dusun Mekar, dekat balai desa">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="lapak-latitude">Latitude (opsional)</label>
                    <input class="form-control" id="lapak-latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $metadata['latitude'] ?? '') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="lapak-longitude">Longitude (opsional)</label>
                    <input class="form-control" id="lapak-longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $metadata['longitude'] ?? '') }}">
                </div>
                <div class="col-12">
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="map_public" value="1" @checked(old('map_public', $metadata['map_public'] ?? false))>
                        <span class="form-check-label">Tampilkan tombol peta menuju lokasi/area ini kepada publik</span>
                    </label>
                    @error('map_public')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    <small class="form-hint">Jangan masukkan alamat rumah atau koordinat pribadi tanpa persetujuan pelapak. Tautan peta hanya tampil jika opsi ini dicentang.</small>
                </div>
            </div>
        </section>

        <div class="d-flex justify-content-end gap-2">
            <a class="btn btn-outline-secondary" href="{{ $adminPath }}/lapak/produk">Batal</a>
            <button class="btn btn-primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Tambah produk' }}</button>
        </div>
    </form>
@endsection

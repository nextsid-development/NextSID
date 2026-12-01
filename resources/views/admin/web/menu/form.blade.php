@extends('layouts.admin')

@section('title', $editing ? 'Ubah menu' : 'Tambah menu')
@section('heading', $editing ? 'Ubah menu' : 'Tambah menu')

@section('content')
    <section class="card">
        <div class="card-header"><h2 class="card-title">Pengaturan item navigasi</h2></div>
        <form method="POST" action="{{ $editing ? $adminPath.'/admin-web/menu/'.$item->id : $adminPath.'/admin-web/menu' }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label required" for="title">Nama menu</label>
                        <input class="form-control @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title', $item->title) }}" maxlength="120" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="parent_id">Menu induk</label>
                        <select class="form-select @error('parent_id') is-invalid @enderror" id="parent_id" name="parent_id">
                            <option value="">Menu utama</option>
                            @foreach ($parentItems as $parent)
                                <option value="{{ $parent->id }}" @selected((string) old('parent_id', $item->parent_id) === (string) $parent->id)>{{ $parent->option_label }}</option>
                            @endforeach
                        </select>
                        @error('parent_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label required" for="link_type">Jenis tautan</label>
                        <select class="form-select @error('link_type') is-invalid @enderror" id="link_type" name="link_type" required>
                            <option value="none" @selected(old('link_type', $item->link_type ?: 'none') === 'none')>Judul saja / submenu</option>
                            <option value="internal" @selected(old('link_type', $item->link_type) === 'internal')>Halaman NextSID</option>
                            <option value="external" @selected(old('link_type', $item->link_type) === 'external')>Website eksternal</option>
                        </select>
                        @error('link_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="url">Tautan</label>
                        <input class="form-control @error('url') is-invalid @enderror" id="url" name="url" value="{{ old('url', $item->url) }}" maxlength="500" placeholder="Contoh internal: artikel · eksternal: https://contoh.id">
                        <div class="form-hint">Halaman internal menerima path NextSID tanpa garis miring awal. Kosongkan untuk jenis “Judul saja”.</div>
                        @error('url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="sort_order">Urutan tampil</label>
                        <input class="form-control @error('sort_order') is-invalid @enderror" id="sort_order" name="sort_order" type="number" min="0" max="1000000" value="{{ old('sort_order', $item->sort_order ?? 0) }}" required>
                        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-4">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->exists ? $item->is_active : true))>
                            <span class="form-check-label">Tampilkan pada portal</span>
                        </label>
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="open_new_tab" value="1" @checked(old('open_new_tab', $item->open_new_tab))>
                            <span class="form-check-label">Buka tautan di tab baru</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary" type="submit">Simpan menu</button>
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/admin-web/menu">Kembali</a>
            </div>
        </form>
    </section>
@endsection

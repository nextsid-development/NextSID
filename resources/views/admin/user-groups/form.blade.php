@extends('layouts.admin')

@section('title', $editing ? 'Ubah grup pengguna' : 'Tambah grup pengguna')
@section('heading', $editing ? 'Ubah grup pengguna' : 'Tambah grup pengguna')

@section('content')
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">{{ $editing ? 'Hak akses '.$group->name : 'Grup pengguna baru' }}</h2>
        </div>
        <form method="POST" action="{{ $adminPath.'/pengaturan-grup'.($editing ? '/'.$group->id : '') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="group-name">Nama grup</label>
                        <input class="form-control" id="group-name" type="text" name="name" value="{{ old('name', $group->name) }}" maxlength="100" required @readonly($group->is_system)>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="group-active">Status</label>
                        <select class="form-select" id="group-active" name="is_active" required>
                            <option value="1" @selected((bool) old('is_active', $group->is_active))>Aktif</option>
                            <option value="0" @selected(! (bool) old('is_active', $group->is_active))>Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="group-description">Deskripsi</label>
                        <textarea class="form-control" id="group-description" name="description" maxlength="500" rows="2">{{ old('description', $group->description) }}</textarea>
                    </div>
                </div>

                <hr>
                <h3 class="h4">Hak akses modul</h3>
                <p class="text-secondary">Lihat = akses halaman, Tambah = buat data, Ubah = edit data, Hapus = hapus data. Nilai ini dipakai sebagai dasar otorisasi NextSID.</p>
                <div class="table-responsive">
                    <table class="table table-vcenter">
                        <thead>
                            <tr>
                                <th>Modul</th>
                                <th class="text-center">Lihat</th>
                                <th class="text-center">Tambah</th>
                                <th class="text-center">Ubah</th>
                                <th class="text-center">Hapus</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($modules as $module)
                                @php
                                    $value = (int) ($permissionMap[$module['key']] ?? 0);
                                @endphp
                                <tr>
                                    <td>{{ $module['label'] }}</td>
                                    <td class="text-center"><input type="checkbox" name="permissions_view[{{ $module['key'] }}]" value="1" @checked($value & 1)></td>
                                    <td class="text-center"><input type="checkbox" name="permissions_create[{{ $module['key'] }}]" value="1" @checked($value & 2)></td>
                                    <td class="text-center"><input type="checkbox" name="permissions_update[{{ $module['key'] }}]" value="1" @checked($value & 4)></td>
                                    <td class="text-center"><input type="checkbox" name="permissions_delete[{{ $module['key'] }}]" value="1" @checked($value & 8)></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end gap-2">
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/pengaturan-grup">Batal</a>
                <button class="btn btn-primary" type="submit">Simpan</button>
            </div>
        </form>
    </section>
@endsection

@extends('layouts.admin')

@section('title', $editing ? 'Ubah pengguna' : 'Tambah pengguna')
@section('heading', $editing ? 'Ubah pengguna' : 'Tambah pengguna')

@section('content')
    <form class="card" method="POST" action="{{ $editing ? $adminPath.'/pengguna/'.$user->id : $adminPath.'/pengguna' }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        <div class="card-header">
            <h2 class="card-title">Informasi akun desa</h2>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label required" for="name">Nama lengkap</label>
                    <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="email">Email untuk login</label>
                    <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="255" autocomplete="username" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="user_group_id">Grup pengguna</label>
                    <select class="form-select @error('user_group_id') is-invalid @enderror" id="user_group_id" name="user_group_id" required>
                        @foreach ($groups as $group)
                            <option value="{{ $group->id }}" data-group-slug="{{ $group->slug }}" @selected((int) old('user_group_id', $user->user_group_id ?? $groups->first(fn ($item) => $item->slug === 'operator')?->id) === $group->id)>
                                {{ $group->name }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-hint">Peran utama dihitung dari grup. Administrator mempertahankan akses administrasi.</div>
                    @error('user_group_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <input type="hidden" name="role" value="{{ old('role', $user->role ?? ($user->is_admin ? 'administrator' : 'operator')) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="village_official_id">Tautkan dengan perangkat desa</label>
                    <select class="form-select @error('village_official_id') is-invalid @enderror" id="village_official_id" name="village_official_id">
                        <option value="">Tidak ditautkan</option>
                        @foreach ($officials as $official)
                            <option value="{{ $official->id }}" @selected((int) old('village_official_id', $user->village_official_id) === $official->id)>
                                {{ $official->position }} — {{ $official->display_name }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-hint">Diperlukan agar akun dapat masuk ke absensi perangkat desa. Akun Kepala Dusun wajib ditautkan ke perangkat dengan jabatan setara.</div>
                    @error('village_official_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6" data-dusun-assignment @if ($groups->firstWhere('id', (int) old('user_group_id', $user->user_group_id ?? $groups->first(fn ($item) => $item->slug === 'operator')?->id))?->slug !== 'kepala-dusun') hidden @endif>
                    <label class="form-label" for="dusun_region_id">Dusun tugas</label>
                    <select class="form-select @error('dusun_region_id') is-invalid @enderror" id="dusun_region_id" name="dusun_region_id">
                        <option value="">Pilih dusun</option>
                        @foreach ($dusunRegions as $region)
                            <option value="{{ $region->id }}" @selected((int) old('dusun_region_id', $user->dusun_region_id) === $region->id)>{{ $region->name }}</option>
                        @endforeach
                    </select>
                    @error('dusun_region_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="is_active">Status akun</label>
                    <select class="form-select @error('is_active') is-invalid @enderror" id="is_active" name="is_active" required>
                        <option value="1" @selected((bool) old('is_active', $user->is_active ?? true))>Aktif</option>
                        <option value="0" @selected(! (bool) old('is_active', $user->is_active ?? true))>Nonaktif</option>
                    </select>
                    @error('is_active')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label{{ $editing ? '' : ' required' }}" for="password">{{ $editing ? 'Kata sandi baru (opsional)' : 'Kata sandi' }}</label>
                    <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" minlength="12" autocomplete="{{ $editing ? 'new-password' : 'new-password' }}" @required(! $editing)>
                    <div class="form-hint">{{ $editing ? 'Kosongkan jika tidak ingin mengganti kata sandi.' : 'Gunakan sedikitnya 12 karakter.' }}</div>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label{{ $editing ? '' : ' required' }}" for="password_confirmation">Konfirmasi kata sandi</label>
                    <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" @required(! $editing)>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between">
            <a class="btn btn-outline-secondary" href="{{ $adminPath }}/pengguna">Kembali</a>
            <button class="btn btn-primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Buat akun' }}</button>
        </div>
    </form>
    <script>
        document.getElementById('user_group_id')?.addEventListener('change', function () {
            const isDusunHead = this.options[this.selectedIndex]?.dataset.groupSlug === 'kepala-dusun';
            document.querySelectorAll('[data-dusun-assignment]').forEach((field) => {
                field.hidden = !isDusunHead;
            });
        });
    </script>
@endsection

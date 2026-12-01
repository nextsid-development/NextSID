@extends('layouts.admin')

@section('title', 'Tenant dan Desa')
@section('heading', 'Tenant dan Desa')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold">Tenant belum dapat dipasang.</div>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-header">
            <h2 class="card-title">Tenant terdaftar</h2>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                <tr>
                    <th>Desa</th>
                    <th>Slug</th>
                    <th>Domain</th>
                    <th class="w-1">Akses</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($tenants as $tenant)
                    <tr>
                        <td class="fw-medium">{{ $tenant['name'] }}</td>
                        <td><code>{{ $tenant['slug'] }}</code></td>
                        <td>{{ implode(', ', $tenant['domains'] ?? []) ?: 'Belum dipetakan' }}</td>
                        <td><a class="btn btn-sm btn-outline-primary" href="/{{ $tenant['slug'] }}">Buka</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if (! $hasPlatformPassword)
        <div class="card mb-3 border-warning">
            <div class="card-header">
                <h2 class="card-title">Siapkan kunci pengelola server</h2>
            </div>
            <form method="post" action="{{ $adminPath }}/tenants/platform-access">
                @csrf
                <div class="card-body">
                    <div class="alert alert-warning">
                        Instalasi lama belum memiliki kunci platform. Hanya administrator yang bertanggung jawab atas hosting/server yang seharusnya menyiapkan kunci ini. Kunci diperlukan sebelum tenant tambahan dapat dipasang.
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="platform-password">Kunci baru (minimal 12 karakter)</label>
                            <input class="form-control" id="platform-password" name="platform_password" type="password" minlength="12" maxlength="255" autocomplete="new-password" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="platform-password-confirmation">Ulangi kunci baru</label>
                            <input class="form-control" id="platform-password-confirmation" name="platform_password_confirmation" type="password" minlength="12" maxlength="255" autocomplete="new-password" required>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end">
                    <button class="btn btn-warning" type="submit">Simpan kunci server</button>
                </div>
            </form>
        </div>
    @else
        <div class="alert alert-success" role="status">Kunci pengelola platform sudah aktif. Hash kunci disimpan di penyimpanan privat.</div>
    @endif

    @if ($hasPlatformPassword)
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Pasang tenant baru</h2>
                <div class="text-secondary">Setiap tenant memakai database sendiri dan tidak dapat membaca data tenant lain.</div>
            </div>
        </div>
        <form method="post" action="{{ $adminPath }}/tenants">
            @csrf
            <div class="card-body">
                <div class="alert alert-info">
                    Database yang sudah berisi tabel akan ditolak dan tidak diubah. Untuk hosting yang tidak memberi hak membuat database, buat database kosong di panel hosting dan berikan aksesnya kepada akun koneksi NextSID.
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="tenant-name">Nama desa</label>
                        <input class="form-control" id="tenant-name" name="name" value="{{ old('name') }}" maxlength="150" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="tenant-slug">Slug</label>
                        <input class="form-control" id="tenant-slug" name="slug" value="{{ old('slug') }}" pattern="[a-z0-9]+(-[a-z0-9]+)*" maxlength="63" required>
                        <div class="form-hint">Gunakan huruf kecil, angka, dan tanda hubung. Slug “install” dicadangkan.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="tenant-database">Nama database kosong</label>
                        <input class="form-control" id="tenant-database" name="database" value="{{ old('database') }}" pattern="[A-Za-z0-9_]+" maxlength="64" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="tenant-domains">Domain (opsional, satu per baris)</label>
                        <textarea class="form-control" id="tenant-domains" name="domains" rows="2">{{ old('domains') }}</textarea>
                        <div class="form-hint">DNS dan virtual host harus diarahkan ke folder public aplikasi. Tanpa domain, tenant tetap dapat diuji dengan jalur /slug.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="tenant-platform-password">Kunci pengelola platform</label>
                        <input class="form-control" id="tenant-platform-password" name="platform_password" type="password" minlength="12" maxlength="255" autocomplete="current-password" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="tenant-district">Kecamatan</label>
                        <input class="form-control" id="tenant-district" name="district" value="{{ old('district') }}" maxlength="150">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="tenant-regency">Kabupaten</label>
                        <input class="form-control" id="tenant-regency" name="regency" value="{{ old('regency') }}" maxlength="150">
                    </div>
                    <div class="col-12">
                        <label class="form-check">
                            <input class="form-check-input" name="create_database" type="checkbox" value="1" @checked(old('create_database', true))>
                            <span class="form-check-label">Buat database jika belum ada (memerlukan hak CREATE DATABASE).</span>
                        </label>
                    </div>
                </div>

                <hr class="my-4">
                <h3 class="h3">Administrator untuk tenant baru</h3>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="tenant-admin-name">Nama</label>
                        <input class="form-control" id="tenant-admin-name" name="admin_name" value="{{ old('admin_name') }}" maxlength="150" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="tenant-admin-email">Email login</label>
                        <input class="form-control" id="tenant-admin-email" name="admin_email" type="email" value="{{ old('admin_email') }}" maxlength="255" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="tenant-admin-password">Kata sandi (minimal 12 karakter)</label>
                        <input class="form-control" id="tenant-admin-password" name="admin_password" type="password" minlength="12" maxlength="255" autocomplete="new-password" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="tenant-admin-password-confirmation">Ulangi kata sandi</label>
                        <input class="form-control" id="tenant-admin-password-confirmation" name="admin_password_confirmation" type="password" minlength="12" maxlength="255" autocomplete="new-password" required>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end">
                <button class="btn btn-primary" type="submit">Pasang tenant</button>
            </div>
        </form>
    </div>
    @endif
@endsection

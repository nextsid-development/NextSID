@extends('layouts.admin')

@section('title', 'Pengaturan Grup')
@section('heading', 'Pengaturan Grup')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->has('group'))
        <div class="alert alert-danger" role="alert">{{ $errors->first('group') }}</div>
    @endif

    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Grup pengguna desa</h2>
                <div class="text-secondary">Grup dan hak modul berlaku untuk database desa yang sedang dibuka.</div>
            </div>
            <div class="card-actions">
                <a class="btn btn-primary" href="{{ $adminPath }}/pengaturan-grup/create">Tambah grup</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr>
                        <th>Nama grup</th>
                        <th>Jenis</th>
                        <th>Pengguna</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($groups as $group)
                        <tr>
                            <td>
                                <div class="fw-medium">{{ $group->name }}</div>
                                @if ($group->description)
                                    <div class="text-secondary small">{{ $group->description }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($group->is_system)
                                    <span class="badge bg-purple-lt">Sistem</span>
                                @else
                                    <span class="badge bg-azure-lt">Kustom</span>
                                @endif
                            </td>
                            <td>{{ $group->users_count }}</td>
                            <td>
                                @if ($group->is_active)
                                    <span class="badge bg-green-lt">Aktif</span>
                                @else
                                    <span class="badge bg-secondary-lt">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/pengaturan-grup/{{ $group->id }}/edit">Ubah hak akses</a>
                                @if (! $group->is_system)
                                    <form class="d-inline" method="POST" action="{{ $adminPath }}/pengaturan-grup/{{ $group->id }}" onsubmit="return confirm('Hapus grup ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-secondary py-5">Belum ada grup pengguna.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

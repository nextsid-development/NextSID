@extends('layouts.admin')

@section('title', 'Pengguna desa')
@section('heading', 'Pengguna desa')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Akun dan hak akses</h2>
                <div class="text-secondary">Akun hanya berlaku untuk desa ini dan disimpan pada database desa.</div>
            </div>
            <div class="card-actions">
                <a class="btn btn-primary" href="{{ $adminPath }}/pengguna/create">Tambah pengguna</a>
            </div>
        </div>
        <div class="card-body border-bottom py-3">
            <form method="GET" action="{{ $adminPath }}/pengguna">
                <div class="row g-2">
                    <div class="col">
                        <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Cari nama atau email" aria-label="Cari pengguna">
                    </div>
                    <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Cari</button></div>
                    @if ($search !== '')
                        <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ $adminPath }}/pengguna">Hapus pencarian</a></div>
                    @endif
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td class="fw-medium">{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>
                                @if ($user->isVillageAdministrator())
                                    <span class="badge bg-purple-lt">Administrator</span>
                                @else
                                    <span class="badge bg-azure-lt">{{ $user->userGroup?->name ?? 'Operator' }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($user->is_active)
                                    <span class="badge bg-green-lt">Aktif</span>
                                @else
                                    <span class="badge bg-secondary-lt">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-secondary" href="{{ $adminPath }}/pengguna/{{ $user->id }}/edit">Ubah</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-secondary py-5">{{ $search !== '' ? 'Tidak ada pengguna yang cocok dengan pencarian.' : 'Belum ada akun pengguna.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="card-footer d-flex align-items-center">
                <p class="m-0 text-secondary">Menampilkan {{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ $users->total() }} akun</p>
                <div class="ms-auto">{{ $users->links() }}</div>
            </div>
        @endif
    </section>
@endsection

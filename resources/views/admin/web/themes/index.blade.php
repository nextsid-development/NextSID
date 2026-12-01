@extends('layouts.admin')

@section('title', 'Tema')
@section('heading', 'Tema')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->has('theme'))
        <div class="alert alert-danger" role="alert">{{ $errors->first('theme') }}</div>
    @endif

    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Tema website desa</h2>
                <div class="text-secondary">Pilih satu tema aktif untuk portal desa. Tema pihak ketiga memakai kontrak aman `nextsid-theme/v1`.</div>
            </div>
            <div class="card-actions d-flex gap-2">
                @if ($isAdministrator)
                    <a class="btn btn-primary" href="{{ $adminPath }}/admin-web/tema/unggah">Unggah tema</a>
                    <form method="POST" action="{{ $adminPath }}/admin-web/tema/pindai">
                        @csrf
                        <button class="btn btn-outline-primary" type="submit">Pindai</button>
                    </form>
                @endif
                <a class="btn btn-outline-secondary" href="{{ request()->attributes->get('village_home_path') }}" target="_blank" rel="noopener">Lihat portal</a>
            </div>
        </div>
        <div class="card-body border-bottom py-3">
            <form method="GET" action="{{ $adminPath }}/admin-web/tema" class="row g-2">
                <div class="col-sm-4">
                    <select class="form-select" name="kategori" aria-label="Kategori tema" onchange="this.form.submit()">
                        <option value="">Semua tipe</option>
                        <option value="umum" @selected($category === 'umum')>Umum</option>
                        <option value="premium" @selected($category === 'premium')>Premium</option>
                    </select>
                </div>
            </form>
        </div>

        <div class="card-body">
            <div class="row row-cards">
                @forelse ($themes as $theme)
                    <div class="col-md-6 col-lg-4">
                        <article class="card h-100">
                            @if ($theme->thumbnail_path)
                                <img class="card-img-top object-fit-cover" src="{{ asset('storage/'.$theme->thumbnail_path) }}" alt="Pratinjau {{ $theme->name }}" style="height: 180px">
                            @else
                                <div class="theme-thumbnail-placeholder d-flex align-items-end p-3">
                                    <span class="avatar avatar-lg bg-white-lt">{{ mb_substr($theme->name, 0, 1) }}</span>
                                </div>
                            @endif
                            <div class="card-body">
                                <div class="d-flex align-items-start justify-content-between gap-2">
                                    <h3 class="card-title mb-1">{{ $theme->name }}</h3>
                                    @if ($theme->is_active)
                                        <span class="badge bg-green-lt">Aktif</span>
                                    @elseif ($theme->is_system)
                                        <span class="badge bg-blue-lt">Sistem</span>
                                    @else
                                        <span class="badge bg-secondary-lt">{{ ucfirst($theme->category) }}</span>
                                    @endif
                                </div>
                                @if ($theme->version)
                                    <div class="text-secondary small mb-2">Versi v{{ ltrim($theme->version, 'v') }} · slug {{ $theme->slug }}</div>
                                @endif
                                @if ($theme->is_system && $theme->slug === 'nextsid-ui')
                                    <div class="small mb-2">By <a href="https://www.syah.my.id" target="_blank" rel="noopener noreferrer">Saipul Bakri</a></div>
                                @endif
                                <p class="text-secondary mb-0">{{ $theme->description ?: 'Tema website desa.' }}</p>
                            </div>
                            <div class="card-footer d-flex flex-wrap gap-2">
                                @if ($isAdministrator)
                                    @if (! $theme->is_active)
                                        <form method="POST" action="{{ $adminPath }}/admin-web/tema/{{ $theme->id }}/aktifkan">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-sm btn-primary" type="submit">Aktifkan</button>
                                        </form>
                                    @else
                                        <button class="btn btn-sm btn-success" type="button" disabled>Aktif</button>
                                    @endif
                                @endif
                                <a class="btn btn-sm btn-outline-secondary" href="{{ $adminPath }}/admin-web/tema/{{ $theme->id }}/pengaturan">Pengaturan</a>
                                @if ($isAdministrator && ! $theme->is_system)
                                    <form method="POST" action="{{ $adminPath }}/admin-web/tema/{{ $theme->id }}" onsubmit="return confirm('Hapus tema ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit" @disabled($theme->is_active)>Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="empty py-5">
                            <p class="empty-title">Tidak ada tema tersedia</p>
                            <p class="empty-subtitle text-secondary">Unggah atau pindai tema berkontrak NextSID.</p>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
        @if ($themes->hasPages())
            <div class="card-footer">{{ $themes->links() }}</div>
        @endif
    </section>

    @push('styles')
        <style>
            .theme-thumbnail-placeholder {
                height: 180px;
                background: linear-gradient(135deg, #153e75 0%, #206bc4 70%, #4299e1 100%);
            }
        </style>
    @endpush
@endsection

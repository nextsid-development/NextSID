<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Panel administrasi pemerintahan {{ $village['name'] }} untuk mengelola layanan dan informasi desa.">
    <meta name="robots" content="noindex, nofollow">
    @include('partials.village-pwa')
    @include('partials.theme-init')
    <title>@yield('title', 'Admin') · {{ filled($village['display_name'] ?? null) ? $village['display_name'] : 'NextSID' }}</title>
    @vite(['resources/css/admin.css', 'resources/js/app.js'])
    @stack('styles')
</head>
@php
    $adminAccessUser = auth()->user();
    $adminAccessUser->loadMissing(['userGroup.permissions']);
    $isPreviewUser = $adminAccessUser->isPreviewAccount();
    $isReadOnlyUser = $isPreviewUser || (! $adminAccessUser->isVillageAdministrator()
        && ! collect(config('admin-group-permissions'))->contains(function ($module): bool {
            $user = auth()->user();

            return $user->hasGroupPermission($module['key'], 2)
                || $user->hasGroupPermission($module['key'], 4)
                || $user->hasGroupPermission($module['key'], 8);
        }));
@endphp
<body class="admin-shell{{ $isReadOnlyUser ? ' admin-readonly' : '' }}">
    <div class="page admin-page">
        <aside class="navbar navbar-vertical navbar-expand-lg">
            <div class="container-fluid">
                <h1 class="navbar-brand navbar-brand-autodark">
                    <a href="{{ $adminPath }}" class="d-flex align-items-center gap-2 text-decoration-none">
                        @if (! empty($village['logo_path']))
                            <img class="brand-logo" src="{{ asset('storage/'.$village['logo_path']) }}" alt="">
                        @else
                            <img class="brand-logo" src="{{ asset('branding/nextsid-badge.png') }}" alt="">
                        @endif
                        <span class="brand-word">{{ filled($village['display_name'] ?? null) ? $village['display_name'] : 'NextSID' }}</span>
                    </a>
                </h1>
                <button class="navbar-toggler" id="admin-nav-toggle" type="button" aria-controls="admin-navigation" aria-expanded="false" aria-label="Buka navigasi admin">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="admin-navigation">
                    @php
                        $adminRelativePath = trim(\Illuminate\Support\Str::after(request()->path(), trim($adminPath, '/')), '/');
                        $moduleKeyByGroup = config('admin-navigation-groups', []);
                        $navigationGroupsByLabel = collect(config('admin-navigation'))->keyBy('label');
                        $categoryIconByLabel = [
                            'Data Desa' => 'building',
                            'Pelayanan Warga' => 'user-plus',
                            'Tata Kelola' => 'archive',
                            'Website & Informasi' => 'globe',
                            'Pengaturan Sistem' => 'settings',
                        ];
                        $groupIconByLabel = [
                            'Info Desa' => 'building',
                            'Kependudukan' => 'users',
                            'Statistik' => 'chart',
                            'Kesehatan' => 'health',
                            'Kehadiran' => 'clock',
                            'Layanan Surat' => 'mail',
                            'Sekretariat' => 'archive',
                            'Buku Administrasi Desa' => 'book',
                            'Keuangan' => 'wallet',
                            'Analisis' => 'analysis',
                            'Bantuan' => 'aid',
                            'Pertanahan' => 'land',
                            'Lapak' => 'shop',
                            'Pengaduan' => 'message',
                            'Pemetaan' => 'map',
                            'Hubung Warga' => 'message',
                            'Pengaturan' => 'settings',
                            'Admin Web' => 'globe',
                            'Layanan Mandiri' => 'user-plus',
                            'Anjungan' => 'monitor',
                            'Satu Data' => 'database',
                            'Buku Tamu' => 'book',
                        ];
                    @endphp
                    <ul class="navbar-nav pt-lg-3">
                        <li class="nav-item">
                            <a class="nav-link admin-nav-link{{ $adminRelativePath === '' ? ' active' : '' }}" href="{{ $adminPath }}" title="Beranda" @if ($adminRelativePath === '') aria-current="page" @endif>
                                @include('partials.admin-icon', ['name' => 'home'])
                                <span class="nav-link-title">Beranda</span>
                            </a>
                        </li>
                        @foreach (config('admin-navigation-categories') as $categoryLabel => $sectionLabels)
                            @php
                                $visibleSections = collect($sectionLabels)
                                    ->map(function (string $sectionLabel) use ($navigationGroupsByLabel, $moduleKeyByGroup, $adminAccessUser, $isPreviewUser) {
                                        $section = $navigationGroupsByLabel->get($sectionLabel);
                                        $moduleKey = $moduleKeyByGroup[$sectionLabel] ?? null;

                                        if ($section === null || $moduleKey === null || ! $adminAccessUser->hasGroupPermission($moduleKey)) {
                                            return null;
                                        }

                                        $visibleItems = collect($section['items'])->filter(function ($item) use ($adminAccessUser, $isPreviewUser): bool {
                                            if (! empty($item['admin_only']) && ! $adminAccessUser->isVillageAdministrator()) {
                                                $hasDelegatedAccess = ($item['path'] ?? null) === 'admin-web/tema'
                                                    && $adminAccessUser->hasGroupPermission('admin-web', 5);

                                                if (! $hasDelegatedAccess) {
                                                    return false;
                                                }
                                            }

                                            $itemPath = trim((string) ($item['path'] ?? ''), '/');

                                            if ($isPreviewUser && preg_match('~^admin-web/(?:komentar|pengunjung)(?:/|$)~', $itemPath) === 1) {
                                                return false;
                                            }

                                            if ($adminAccessUser->isDusunHeadAccount() && $itemPath !== 'penduduk') {
                                                return false;
                                            }

                                            return true;
                                        })->values();

                                        $sectionModule = ! \Illuminate\Support\Facades\Schema::hasTable('village_modules')
                                            ? null
                                            : \App\Models\VillageModule::query()->find($moduleKey);

                                        if (
                                            $visibleItems->isEmpty()
                                            || ($sectionModule !== null && (! $sectionModule->is_available || ! $sectionModule->is_enabled))
                                        ) {
                                            return null;
                                        }

                                        return [
                                            'label' => $sectionLabel,
                                            'items' => $visibleItems,
                                        ];
                                    })
                                    ->filter()
                                    ->values();
                                $categoryIsActive = $visibleSections->contains(function (array $section) use ($adminRelativePath): bool {
                                    return $section['items']->contains(function (array $item) use ($adminRelativePath): bool {
                                        $itemPath = trim((string) ($item['path'] ?? ''), '/');

                                        return $itemPath !== ''
                                            && ($adminRelativePath === $itemPath || str_starts_with($adminRelativePath, $itemPath.'/'));
                                    });
                                });
                            @endphp
                            @if ($visibleSections->isNotEmpty())
                                <li class="nav-item admin-nav-group admin-nav-category">
                                    <details {{ $categoryIsActive ? 'open' : '' }}>
                                        <summary class="nav-link admin-nav-link{{ $categoryIsActive ? ' active' : '' }}" title="{{ $categoryLabel }}">
                                            @include('partials.admin-icon', ['name' => $categoryIconByLabel[$categoryLabel] ?? 'grid'])
                                            <span class="nav-link-title">{{ $categoryLabel }}</span>
                                        </summary>
                                        <ul class="navbar-nav admin-nav-items admin-nav-sections">
                                            @foreach ($visibleSections as $section)
                                                @php
                                                    $activeItemPath = $section['items']
                                                        ->pluck('path')
                                                        ->filter(fn ($path) => filled($path) && ($adminRelativePath === trim($path, '/') || str_starts_with($adminRelativePath, trim($path, '/').'/')))
                                                        ->sortByDesc(fn ($path) => strlen(trim($path, '/')))
                                                        ->first();
                                                    $sectionIsActive = $activeItemPath !== null;
                                                @endphp
                                                <li class="nav-item admin-nav-group admin-nav-section">
                                                    <details {{ $sectionIsActive ? 'open' : '' }}>
                                                        <summary class="nav-link admin-nav-link{{ $sectionIsActive ? ' active' : '' }}" title="{{ $section['label'] }}">
                                                            @include('partials.admin-icon', ['name' => $groupIconByLabel[$section['label']] ?? 'grid'])
                                                            <span class="nav-link-title">{{ $section['label'] }}</span>
                                                        </summary>
                                                        <ul class="navbar-nav admin-nav-items">
                                                            @foreach ($section['items'] as $item)
                                                                @php
                                                                    $itemPath = trim($item['path'] ?? '', '/');
                                                                    $itemIsActive = $itemPath !== '' && $itemPath === $activeItemPath;
                                                                @endphp
                                                                <li class="nav-item">
                                                                    @if ($itemPath !== '')
                                                                        <a class="nav-link ps-4{{ $itemIsActive ? ' active' : '' }}" href="{{ $adminPath.'/'.$itemPath }}" title="{{ $item['label'] }}" @if ($adminRelativePath === $itemPath) aria-current="page" @endif>
                                                                            <span class="nav-link-title">{{ $item['label'] }}</span>
                                                                        </a>
                                                                    @else
                                                                        <span class="nav-link ps-4 disabled" aria-disabled="true">
                                                                            <span class="nav-link-title">{{ $item['label'] }}</span>
                                                                            <span class="badge bg-secondary-lt ms-auto">Segera</span>
                                                                        </span>
                                                                    @endif
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    </details>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </details>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                    <div class="mt-auto pt-4">
                        <div class="text-secondary small mb-2">{{ $village['display_name'] ?? $village['name'] }}</div>
                        <a class="btn btn-outline-secondary w-100" href="{{ request()->attributes->get('village_home_path') }}">Lihat portal publik</a>
                    </div>
                </div>
            </div>
        </aside>

        <div class="page-wrapper">
            <header class="navbar navbar-expand-md d-print-none sticky-top">
                <div class="container-xl">
                    <div class="navbar-nav flex-row order-md-last admin-header-userbar">
                        <div class="admin-header-controls">
                        <button class="btn btn-icon btn-ghost-secondary" type="button" data-admin-font-size="decrease" aria-label="Perkecil teks" title="Perkecil teks">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19 9 5l5 14"/><path d="M5.5 15h7"/><path d="M16 12h6"/></svg>
                        </button>
                        <button class="btn btn-icon btn-ghost-secondary" type="button" data-admin-font-size="increase" aria-label="Perbesar teks" title="Perbesar teks">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19 9 5l5 14"/><path d="M5.5 15h7"/><path d="M16 12h6"/><path d="M19 9v6"/></svg>
                        </button>
                        <button class="btn btn-icon btn-ghost-secondary" type="button" data-admin-monochrome aria-label="Aktifkan tampilan monokrom" title="Aktifkan tampilan monokrom" aria-pressed="false">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3v18a9 9 0 0 0 0-18Z"/></svg>
                        </button>
                        @php($adminNotifications = $adminNotifications ?? [])
                        @php($notificationCount = collect($adminNotifications)->sum('count'))
                        <details class="admin-notification-menu">
                            <summary class="btn btn-icon btn-ghost-secondary admin-notification-toggle" aria-label="{{ $notificationCount > 0 ? 'Notifikasi, '.$notificationCount.' perlu ditindaklanjuti' : 'Notifikasi, tidak ada tugas baru' }}" title="Notifikasi">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
                                @if ($notificationCount > 0)
                                    <span class="admin-notification-indicator" aria-hidden="true"></span>
                                    <span class="visually-hidden">{{ $notificationCount }} notifikasi perlu ditindaklanjuti</span>
                                @endif
                            </summary>
                            <div class="admin-notification-panel" role="region" aria-label="Notifikasi yang perlu ditindaklanjuti">
                                <h2 class="h4 mb-3">Notifikasi</h2>
                                @forelse ($adminNotifications as $notification)
                                    <a class="admin-notification-item" href="{{ $notification['url'] }}">
                                        <span class="dashboard-stat-icon bg-blue-lt text-blue">@include('partials.admin-icon', ['name' => $notification['icon']])</span>
                                        <span class="flex-fill min-w-0">
                                            <span class="d-block fw-medium">{{ $notification['label'] }}</span>
                                            <span class="d-block text-secondary small">{{ $notification['description'] }}</span>
                                        </span>
                                        <span class="badge bg-yellow-lt">{{ number_format($notification['count'], 0, ',', '.') }}</span>
                                    </a>
                                @empty
                                    <p class="text-secondary mb-0">Tidak ada notifikasi baru.</p>
                                @endforelse
                            </div>
                        </details>
                        <button class="btn btn-icon btn-ghost-secondary" type="button" data-theme-toggle aria-label="Aktifkan mode gelap" title="Aktifkan mode gelap" aria-pressed="false">
                            <svg class="theme-icon-light" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.985 12.486a9 9 0 1 1-9.473-9.472c.405-.022.617.46.402.803a6.5 6.5 0 0 0 8.268 8.268c.344-.215.825-.003.803.401"/></svg>
                            <svg class="theme-icon-dark" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.42 1.42"/><path d="m17.65 17.65 1.42 1.42"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.35 17.65-1.42 1.42"/><path d="m19.07 4.93-1.42 1.42"/></svg>
                            <span class="visually-hidden">Ubah tema tampilan</span>
                        </button>
                        </div>
                        <span class="nav-link d-flex lh-1 text-reset p-0 ms-2">
                            <span class="avatar avatar-sm bg-blue-lt">{{ mb_substr($village['display_name'] ?? $village['name'], 0, 1) }}</span>
                            <span class="d-none d-md-block ps-2">
                                <span class="d-block">{{ auth()->user()->name }}</span>
                                <span class="d-block mt-1 small text-secondary">{{ $village['display_name'] ?? $village['name'] }}</span>
                            </span>
                        </span>
                        <form class="ms-3" method="POST" action="{{ $adminPath }}/logout">
                            @csrf
                            <button class="btn btn-outline-secondary btn-sm" type="submit">Keluar</button>
                        </form>
                    </div>
                    <div class="navbar-nav">
                        <button class="btn btn-icon btn-ghost-secondary me-2 d-none d-lg-inline-flex" type="button" data-admin-sidebar-toggle aria-label="Ciutkan menu samping" title="Ciutkan menu samping" aria-pressed="false">
                            <span class="admin-sidebar-collapse-icon">@include('partials.admin-icon', ['name' => 'collapse'])</span>
                            <span class="admin-sidebar-expand-icon">@include('partials.admin-icon', ['name' => 'expand'])</span>
                        </button>
                        <span class="badge bg-blue-lt">{{ $isPreviewUser ? 'Preview · hanya lihat' : ($adminAccessUser->isVillageAdministrator() ? 'Admin desa' : $adminAccessUser->userGroup?->name) }}</span>
                    </div>
                </div>
            </header>

            <div class="page-header d-print-none">
                <div class="container-xl">
                    <div class="row g-2 align-items-center">
                        <div class="col">
                            <div class="page-pretitle">{{ $village['display_name'] ?? $village['name'] }}</div>
                            <h1 class="page-title">@yield('heading', 'Beranda')</h1>
                        </div>
                    </div>
                </div>
            </div>

            <main class="page-body">
                <div class="container-xl">
                    @yield('content')
                </div>
            </main>

            <footer class="footer footer-transparent d-print-none">
                <div class="container-xl">
                    <div class="text-center text-secondary">NextSID v{{ config('app.version') }} · Open source untuk desa</div>
                </div>
            </footer>
        </div>
    </div>
    <nav class="admin-mobile-dock d-lg-none" aria-label="Navigasi cepat admin">
        <a href="{{ $adminPath }}" aria-label="Beranda admin">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m3 10 9-7 9 7"/><path d="M5 9v12h14V9"/></svg>
            <span>Beranda</span>
        </a>
        @if ($adminAccessUser->hasGroupPermission('kependudukan') && (! \Illuminate\Support\Facades\Schema::hasTable('village_modules') || optional(\App\Models\VillageModule::query()->find('kependudukan'))->is_enabled))
        <a href="{{ $adminPath }}/penduduk" aria-label="Penduduk">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            <span>Penduduk</span>
        </a>
        @endif
        @if ($adminAccessUser->hasGroupPermission('layanan-surat'))
        <a href="{{ $adminPath }}/surat" aria-label="Arsip surat">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16h16V8z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h8"/></svg>
            <span>Surat</span>
        </a>
        @endif
        @if ($adminAccessUser->hasGroupPermission('admin-web'))
        <a href="{{ $adminPath }}/admin-web/artikel" aria-label="Artikel admin">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            <span>Artikel</span>
        </a>
        @endif
    </nav>
</body>
</html>

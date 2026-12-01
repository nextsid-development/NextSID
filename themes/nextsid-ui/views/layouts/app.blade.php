<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $publicVillageName = $village['display_name'] ?? 'Desa '.$village['name'];
        $publicPortalTitle = 'Portal '.($village['administrative_term'] ?? 'Desa');
        $villageOgImage = ! empty($village['logo_path'])
            ? url(app(\App\Services\PublicWebpImages::class)->url($village['logo_path']))
            : asset('icons/icon-512x512.webp');
    @endphp
    <script>
        if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
            document.documentElement.classList.add('pwa-standalone');
        }
    </script>
    <meta name="description" content="@yield('description', 'Portal informasi dan layanan '.$village['name'].' yang dikelola dengan NextSID UI.')">
    <meta name="robots" content="@yield('robots', 'index, follow')">
    @include('partials.village-pwa')
    <meta name="author" content="{{ $village['name'] }}">
    <meta name="format-detection" content="telephone=no">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="{{ $village['name'] }} | NextSID">
    <meta property="og:title" content="@yield('title', $publicPortalTitle) · {{ $publicVillageName }}">
    <meta property="og:description" content="@yield('description', 'Portal informasi dan layanan '.$village['name'].' yang dikelola dengan NextSID UI.')">
    <meta property="og:url" content="{{ url()->current() }}">
    @hasSection('og_image')
        <meta property="og:image" content="@yield('og_image')">
        <meta property="og:image:alt" content="@yield('og_image_alt', 'Berita '.$village['name'])">
        <meta name="twitter:image" content="@yield('og_image')">
    @else
        <meta property="og:image" content="{{ $villageOgImage }}">
        <meta property="og:image:alt" content="Lambang {{ $village['name'] }}">
        <meta name="twitter:image" content="{{ $villageOgImage }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', $publicPortalTitle) · {{ $publicVillageName }}">
    <meta name="twitter:description" content="@yield('description', 'Portal informasi dan layanan '.$village['name'].' yang dikelola dengan NextSID UI.')">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ $publicVillageName }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <title>@yield('title', $publicPortalTitle) · {{ $publicVillageName }} · NextSID</title>
    @php
        $nextSidSchemaJson = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'GovernmentOrganization',
            'name' => $village['name'],
            'url' => url((string) (request()->attributes->get('village_home_path') ?: '/')),
            'address' => ! empty($village['office_address']) ? $village['office_address'] : null,
            'telephone' => $village['phone'] ?? null,
            'email' => $village['email'] ?? null,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
    @endphp
    <script type="application/ld+json">
        {!! $nextSidSchemaJson !!}
    </script>
    @include('partials.theme-init')
    @include('partials.village-public-theme-assets')
</head>
<body>
    <div class="pwa-startup-screen" data-pwa-startup role="status" aria-live="polite">
        <div class="pwa-startup-content">
            @if (! empty($village['logo_path']))
                <img class="pwa-startup-logo" src="{{ app(\App\Services\PublicWebpImages::class)->url($village['logo_path']) }}" alt="Lambang {{ $publicVillageName }}" width="112" height="112">
            @else
                <img class="pwa-startup-logo" src="{{ asset('branding/nextsid-badge.webp') }}" alt="Logo NextSID" width="112" height="112">
            @endif
            <strong>{{ $publicVillageName }}</strong>
            <span class="pwa-startup-spinner" aria-hidden="true"></span>
        </div>
        <footer class="pwa-startup-footer">
            <a href="https://github.com/nextsid-development/NextSID-tema" target="_blank" rel="noopener noreferrer">NextSID UI v{{ config('app.theme_version', '1.0.0') }}</a>
            -
            <a href="https://github.com/nextsid-development/NextSID" target="_blank" rel="noopener noreferrer">NextSID v{{ config('app.version') }}</a>
        </footer>
    </div>
    <div class="page">
        @php
            $publicPath = rtrim((string) request()->attributes->get('village_home_path'), '/');
        @endphp
        @if ($tickers->isNotEmpty())
            <div class="village-ticker d-print-none" role="region" aria-label="Informasi berjalan">
                <span class="village-ticker-label">Info</span>
                <div class="village-ticker-window">
                    @foreach ([false, true] as $isDuplicate)
                        <div class="village-ticker-track" @if ($isDuplicate) aria-hidden="true" @endif>
                            @foreach ($tickers as $ticker)
                                <span class="village-ticker-item">
                                    @if ($isDuplicate)
                                        {{ $ticker->text }}
                                    @elseif ($ticker->link_type === 'external')
                                        <a href="{{ $ticker->url }}" target="_blank" rel="noopener noreferrer">{{ $ticker->text }}</a>
                                    @elseif ($ticker->link_type === 'internal' && $ticker->article)
                                        <a href="{{ $publicPath }}/artikel/{{ $ticker->article->slug }}">{{ $ticker->text }}</a>
                                    @else
                                        {{ $ticker->text }}
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    @endforeach
                </div>
                @if ($socialLinks->isNotEmpty())
                    <nav class="village-ticker-social" aria-label="Media sosial desa">
                        @foreach ($socialLinks as $socialLink)
                            <a href="{{ $socialLink->url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $socialLink->name }}" title="{{ $socialLink->name }}">
                                @include('partials.social-icon', ['socialLink' => $socialLink])
                            </a>
                        @endforeach
                    </nav>
                @endif
            </div>
        @endif
        <header class="navbar navbar-expand-md public-navbar d-print-none">
            <div class="container-xl">
                <a class="navbar-brand navbar-brand-autodark pe-0 pe-md-3" href="{{ request()->attributes->get('village_home_path') }}" aria-label="{{ $publicVillageName }} beranda">
                    @if (! empty($village['logo_path']))
                        <img class="brand-logo" src="{{ app(\App\Services\PublicWebpImages::class)->url($village['logo_path']) }}" alt="Lambang {{ $publicVillageName }}" width="44" height="44" decoding="async">
                    @else
                        <img class="brand-logo" src="{{ asset('branding/nextsid-badge.webp') }}" alt="Logo NextSID" width="44" height="44" decoding="async">
                    @endif
                    <span class="brand-copy">
                        <strong class="brand-word">{{ $publicVillageName }}</strong>
                        @if (! empty($village['district']) || ! empty($village['regency']))
                            <small class="brand-location">
                                @if (! empty($village['district']))Kec. {{ $village['district'] }}@endif
                                @if (! empty($village['district']) && ! empty($village['regency'])), @endif
                                @if (! empty($village['regency']))Kab. {{ $village['regency'] }}@endif
                            </small>
                        @endif
                    </span>
                </a>
                <div class="navbar-nav flex-row order-md-last">
                    <div class="color-swatch-control theme-control" data-theme-control>
                        <button class="btn btn-icon btn-ghost-secondary" type="button" data-theme-menu-toggle aria-label="Pilih warna dan tampilan" title="Pilih warna dan tampilan" aria-expanded="false" aria-controls="theme-menu">
                            <svg class="theme-palette-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 3a9 9 0 1 0 0 18h1.3a2.7 2.7 0 0 0 1.8-4.7 1.5 1.5 0 0 1 1-2.6H19a2 2 0 0 0 2-2 9 9 0 0 0-9-8.7z"/>
                                <path d="M7.5 10h.01M10 7.5h.01M14 7.5h.01M16.5 10h.01"/>
                            </svg>
                        </button>
                        <div class="theme-menu" id="theme-menu" data-theme-menu hidden>
                            <button class="theme-mode-option" type="button" data-theme-mode-toggle aria-pressed="false">
                                <svg class="theme-mode-sun" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.42 1.42"/><path d="m17.65 17.65 1.42 1.42"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.35 17.65-1.42 1.42"/><path d="m19.07 4.93-1.42 1.42"/></svg>
                                <svg class="theme-mode-moon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.985 12.486a9 9 0 1 1-9.473-9.472c.405-.022.617.46.402.803a6.5 6.5 0 0 0 8.268 8.268c.344-.215.825-.003.803.401"/></svg>
                                <span data-theme-mode-label>Mode gelap</span>
                            </button>
                            <span class="theme-menu-label">Ukuran tampilan</span>
                            <div class="theme-display-controls">
                                <button type="button" data-admin-font-size="decrease" aria-label="Perkecil tampilan" title="Perkecil tampilan">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19 9 5l5 14"/><path d="M5.5 15h7"/><path d="M16 12h6"/></svg>
                                    <span>Perkecil</span>
                                </button>
                                <button type="button" data-admin-font-size="increase" aria-label="Perbesar tampilan" title="Perbesar tampilan">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19 9 5l5 14"/><path d="M5.5 15h7"/><path d="M16 12h6"/><path d="M19 9v6"/></svg>
                                    <span>Perbesar</span>
                                </button>
                            </div>
                            <button class="theme-mode-option" type="button" data-admin-monochrome aria-label="Aktifkan tampilan monokrom" title="Aktifkan tampilan monokrom" aria-pressed="false">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3v18a9 9 0 0 0 0-18Z"/></svg>
                                <span>Tampilan monokrom</span>
                            </button>
                            <span class="theme-menu-label">Warna tema</span>
                            <div class="color-swatch-menu-grid">
                                @foreach ([
                                    'blue' => '#206bc4',
                                    'navy' => '#1e3a8a',
                                    'teal' => '#0f766e',
                                    'green' => '#2fb344',
                                    'lime' => '#65a30d',
                                    'yellow' => '#d97706',
                                    'orange' => '#ea580c',
                                    'red' => '#dc2626',
                                    'pink' => '#db2777',
                                    'purple' => '#7c3aed',
                                    'indigo' => '#4f46e5',
                                    'cyan' => '#0891b2',
                                ] as $colorName => $colorValue)
                                    <button type="button" data-theme-color="{{ $colorValue }}" data-theme-color-name="{{ $colorName }}" title="{{ ucfirst($colorName) }}" aria-label="Gunakan warna {{ $colorName }}" aria-pressed="false">
                                        <span style="background: {{ $colorValue }}"></span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="translate-control" data-translate-control title="Terjemahkan halaman">
                        <button class="btn btn-icon btn-ghost-secondary" type="button" data-translate-toggle aria-label="Pilih bahasa" aria-expanded="false">
                            <svg class="line translate-icon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path class="c" d="M19.06 18.6699L16.92 14.3999L14.78 18.6699"></path>
                                <path class="c" d="M15.1699 17.9099H18.6899"></path>
                                <path d="M16.9201 22.0001C14.1201 22.0001 11.8401 19.73 11.8401 16.92C11.8401 14.12 14.1101 11.8401 16.9201 11.8401C19.7201 11.8401 22.0001 14.11 22.0001 16.92C22.0001 19.73 19.7301 22.0001 16.9201 22.0001Z"></path>
                                <path d="M5.02 2H8.94C11.01 2 12.01 3.00002 11.96 5.02002V8.94C12.01 11.01 11.01 12.01 8.94 11.96H5.02C3 12 2 11 2 8.92999V5.01001C2 3.00001 3 2 5.02 2Z"></path>
                                <path class="c" d="M9.00995 5.84985H4.94995"></path>
                                <path class="c" d="M6.96997 5.16992V5.84991"></path>
                                <path class="c" d="M7.98994 5.83984C7.98994 7.58984 6.61994 9.00983 4.93994 9.00983"></path>
                                <path class="c" d="M9.0099 9.01001C8.2799 9.01001 7.61991 8.62 7.15991 8"></path>
                                <path d="M2 15C2 18.87 5.13 22 9 22L7.95 20.25"></path>
                                <path d="M22 9C22 5.13 18.87 2 15 2L16.05 3.75"></path>
                            </svg>
                        </button>
                        <div class="translate-menu" data-translate-menu hidden>
                            <button type="button" data-google-translate="id">Indonesia</button>
                            <button type="button" data-google-translate="en">English</button>
                            <button type="button" data-google-translate="jw">Basa Jawa</button>
                            <button type="button" data-google-translate="min">Baso Minang</button>
                            <button type="button" data-google-translate="su">Basa Sunda</button>
                            <p class="translate-menu-status" data-translate-status role="status" hidden></p>
                        </div>
                    </div>
                    <button class="navbar-toggler" id="mobile-nav-toggle" type="button" aria-controls="main-navigation" aria-expanded="false" aria-label="Buka navigasi">
                        <svg class="burger-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                            <path class="burger-line-top" d="M4 6h16"/>
                            <path class="burger-line-middle" d="M8 12h12"/>
                            <path class="burger-line-bottom" d="M4 18h16"/>
                        </svg>
                    </button>
                </div>
                <div class="collapse navbar-collapse" id="main-navigation">
                    <div class="navbar-nav">
                        @foreach ($publicMenu as $entry)
                            @php
                                $menuItem = $entry['item'];
                                $menuHref = $menuItem->link_type === 'external'
                                    ? $menuItem->url
                                    : ($menuItem->url ? $publicPath.'/'.ltrim($menuItem->url, '/') : ($publicPath ?: '/'));
                            @endphp
                            @if ($entry['children'] === [])
                                @if ($menuItem->link_type === 'none')
                                    <a class="nav-link" href="{{ $menuHref }}"><span class="nav-link-title">{{ $menuItem->title }}</span></a>
                                @else
                                    <a class="nav-link" href="{{ $menuHref }}" @if ($menuItem->open_new_tab) target="_blank" rel="noopener noreferrer" @endif><span class="nav-link-title">{{ $menuItem->title }}</span></a>
                                @endif
                            @else
                                <details class="public-nav-group">
                                    <summary class="nav-link"><span class="nav-link-title">{{ $menuItem->title }}</span></summary>
                                    <ul class="public-menu-subitems">
                                        @if ($menuItem->link_type !== 'none')
                                            <li><a class="dropdown-item" href="{{ $menuHref }}" @if ($menuItem->open_new_tab) target="_blank" rel="noopener noreferrer" @endif>Buka {{ $menuItem->title }}</a></li>
                                        @endif
                                        @include('partials.public-menu-items', ['items' => $entry['children'], 'publicPath' => $publicPath])
                                    </ul>
                                </details>
                            @endif
                        @endforeach
                    </div>
                    <div class="ms-auto d-none d-md-flex"></div>
                </div>
            </div>
        </header>

        <div class="page-wrapper">
            <main class="page-body">
                <div class="container-xl">
                    @yield('content')
                </div>
            </main>

            @if ($publicWidgets !== [])
                <section class="container-xl pb-4" aria-label="Widget website">
                    <div class="nextsid-widget-grid">
                        @foreach ($publicWidgets as $publicWidget)
                            @include('partials.public-widget', $publicWidget)
                        @endforeach
                    </div>
                </section>
            @endif

            <footer class="footer footer-transparent d-print-none">
                <div class="container-xl">
                    @php
                        $footerPhone = trim((string) ($village['phone'] ?? ''));
                        $whatsappDigits = preg_replace('/\D+/', '', $footerPhone) ?: '';
                        if (str_starts_with($whatsappDigits, '0')) {
                            $whatsappDigits = '62'.substr($whatsappDigits, 1);
                        } elseif (str_starts_with($whatsappDigits, '8')) {
                            $whatsappDigits = '62'.$whatsappDigits;
                        }
                    @endphp
                    <div class="nextsid-footer-layout">
                        <section class="nextsid-footer-identity" aria-label="Kontak pemerintah desa">
                            @if (! empty($village['logo_path']))
                                <img class="nextsid-footer-logo" src="{{ app(\App\Services\PublicWebpImages::class)->url($village['logo_path']) }}" alt="Lambang {{ $publicVillageName }}" width="84" height="84" loading="lazy">
                            @else
                                <img class="nextsid-footer-logo" src="{{ asset('branding/nextsid-badge.webp') }}" alt="Logo NextSID" width="84" height="84" loading="lazy">
                            @endif
                            <h2>Pemerintah {{ $publicVillageName }}</h2>
                            @if (! empty($village['office_address']))<p>{{ $village['office_address'] }}</p>@endif
                            @if (! empty($village['district']) || ! empty($village['regency']))
                                <p>
                                    @if (! empty($village['district']))Kec. {{ $village['district'] }}@endif
                                    @if (! empty($village['district']) && ! empty($village['regency'])), @endif
                                    @if (! empty($village['regency']))Kab. {{ $village['regency'] }}@endif
                                </p>
                            @endif
                            @if (! empty($village['email']))
                                <p><a href="mailto:{{ $village['email'] }}">{{ $village['email'] }}</a></p>
                            @endif
                            @if ($footerPhone !== '')
                                <p>
                                    @if ($whatsappDigits !== '')
                                        <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener noreferrer">WhatsApp {{ $footerPhone }}</a>
                                    @else
                                        {{ $footerPhone }}
                                    @endif
                                </p>
                            @endif
                            @if ($socialLinks->isNotEmpty())
                                <nav class="nextsid-footer-social" aria-label="Media sosial desa">
                                    @foreach ($socialLinks as $socialLink)
                                        <a href="{{ $socialLink->url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $socialLink->name }}" title="{{ $socialLink->name }}">
                                            @include('partials.social-icon', ['socialLink' => $socialLink])
                                        </a>
                                    @endforeach
                                </nav>
                            @endif
                        </section>

                    <div class="nextsid-footer-map-grid">
                        <section class="nextsid-footer-map-card">
                            <h2>Lokasi Kantor Desa</h2>
                            @if ($footerMapConfig && $footerMapOffice)
                                <div
                                    class="nextsid-map nextsid-footer-map"
                                    data-map-config="{{ json_encode($footerMapConfig, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
                                    data-map-features="[]"
                                    data-map-office="{{ json_encode($footerMapOffice, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
                                    aria-label="Peta lokasi kantor {{ $publicVillageName }}"
                                    role="application"></div>
                            @else
                                <p class="mb-0">Atur koordinat kantor desa pada Identitas Desa untuk menampilkan peta.</p>
                            @endif
                        </section>
                        <section class="nextsid-footer-map-card">
                            <h2>Wilayah Desa</h2>
                            @if ($footerAreaMapConfig && $footerMapOffice)
                                <div
                                    class="nextsid-map nextsid-footer-map"
                                    data-map-config="{{ json_encode($footerAreaMapConfig, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
                                    data-map-features="[]"
                                    data-map-boundary="{{ json_encode($footerMapBoundary, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
                                    @if ($footerMapBoundary) data-map-fit-boundary="true" @endif
                                    aria-label="Peta wilayah {{ $publicVillageName }}"
                                    role="application"></div>
                                @if (! $footerMapBoundary)
                                    <p class="nextsid-footer-map-note">Batas wilayah belum diatur pada Identitas Desa.</p>
                                @endif
                            @else
                                <p class="mb-0">Atur koordinat kantor dan batas wilayah pada Identitas Desa untuk menampilkan peta.</p>
                            @endif
                        </section>
                    </div>
                    </div>

                    <div class="nextsid-footer-bottom">
                        <span>&copy; {{ now()->year }} {{ $publicVillageName }}</span>
                        <span>
                            <a href="https://github.com/nextsid-development/NextSID-tema" target="_blank" rel="noopener noreferrer">NextSID UI v{{ config('app.theme_version', '1.0.0') }}</a>
                            ·
                            <a href="https://github.com/nextsid-development/NextSID" target="_blank" rel="noopener noreferrer">NextSID v{{ config('app.version') }}</a>
                        </span>
                    </div>
                </div>
            </footer>
        </div>
    </div>
    <nav class="mobile-dock d-md-none" aria-label="Navigasi cepat">
        @php
            $mobileCurrentPath = trim((string) request()->path(), '/');
            $mobileBasePath = trim($publicPath, '/');
        @endphp
        <a class="mobile-dock-item {{ $mobileBasePath === '' ? ($mobileCurrentPath === '' ? 'active' : '') : (str_starts_with($mobileCurrentPath, $mobileBasePath) && $mobileCurrentPath === $mobileBasePath ? 'active' : '') }}" href="{{ request()->attributes->get('village_home_path') }}" @if ($mobileCurrentPath === $mobileBasePath) aria-current="page" @endif>
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 10 9-7 9 7"/><path d="M5 9v12h14V9"/><path d="M9 21v-7h6v7"/></svg>
            <span>Beranda</span>
        </a>
        <button class="mobile-dock-item" type="button" data-mobile-search-toggle aria-haspopup="dialog" aria-controls="mobile-search-dialog">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
            <span>Cari</span>
        </button>
        <button class="mobile-dock-item mobile-dock-menu" type="button" id="mobile-nav-toggle-bottom" aria-label="Buka menu navigasi" aria-controls="main-navigation" aria-expanded="false">
            <span class="mobile-dock-menu-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/></svg>
            </span>
        </button>
        <div class="mobile-dock-theme" data-theme-control>
            <button class="mobile-dock-item" type="button" data-theme-menu-toggle aria-label="Pilih warna dan tampilan" title="Pilih warna dan tampilan" aria-expanded="false" aria-controls="theme-menu">
                <svg class="theme-palette-icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a9 9 0 1 0 0 18h1.3a2.7 2.7 0 0 0 1.8-4.7 1.5 1.5 0 0 1 1-2.6H19a2 2 0 0 0 2-2 9 9 0 0 0-9-8.7z"/><path d="M7.5 10h.01M10 7.5h.01M14 7.5h.01M16.5 10h.01"/></svg>
                <span>Tema</span>
            </button>
        </div>
        <button class="mobile-dock-item" type="button" data-scroll-to-top aria-label="Kembali ke atas">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg>
            <span>Atas</span>
        </button>
    </nav>
    <div class="mobile-search-overlay" data-mobile-search hidden>
        <button class="mobile-search-backdrop" type="button" data-mobile-search-close aria-label="Tutup pencarian"></button>
        <section class="mobile-search-dialog" id="mobile-search-dialog" role="dialog" aria-modal="true" aria-labelledby="mobile-search-title">
            <div class="mobile-search-heading">
                <h2 id="mobile-search-title">Cari informasi desa</h2>
                <button type="button" class="btn btn-icon btn-ghost-secondary" data-mobile-search-close aria-label="Tutup">×</button>
            </div>
            <form action="{{ $publicPath }}/cari" method="get" role="search">
                <label class="form-label" for="mobile-search-query">Artikel, halaman, atau fitur</label>
                <div class="input-group">
                    <input class="form-control" id="mobile-search-query" type="search" name="q" maxlength="100" placeholder="Ketik kata kunci..." required>
                    <button class="btn btn-primary" type="submit">Cari</button>
                </div>
            </form>
        </section>
    </div>
    <aside class="pwa-install-prompt" data-pwa-install-banner hidden aria-labelledby="pwa-install-title">
        <div class="pwa-install-copy">
            <span class="pwa-install-kicker">Akses lebih praktis</span>
            <h2 id="pwa-install-title">Pasang aplikasi {{ $publicVillageName }}</h2>
            <p data-pwa-install-message>Buka informasi dan layanan desa langsung dari layar utama perangkat.</p>
            <p class="pwa-install-help" data-pwa-install-help hidden></p>
        </div>
        <div class="pwa-install-actions">
            <button class="btn btn-primary btn-sm" type="button" data-pwa-install-action>Pasang aplikasi</button>
            <button class="btn btn-ghost-secondary btn-sm" type="button" data-pwa-install-dismiss>Nanti</button>
        </div>
    </aside>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelector('[data-pwa-startup]')?.remove();
        });
    </script>
</body>
</html>

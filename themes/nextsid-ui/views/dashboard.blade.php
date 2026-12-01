@extends('layouts.app')

@section('title', 'Beranda')
@section('heading', 'Website Resmi Pemerintah '.$village['display_name'])
@section('description', 'Portal informasi, layanan, aparatur, artikel, galeri, dan wilayah '.$village['display_name'].'.')

@push('styles')
    <style>
        body .page-wrapper > .page-header { display: none; }
    </style>
@endpush

@section('content')
    @php
        $publicPath = rtrim((string) request()->attributes->get('village_home_path'), '/');
        $publicVillageName = $village['display_name'] ?? 'Desa '.$village['name'];
        $populationTotal = (int) ($populationStats['total'] ?? 0);
        $populationMen = (int) ($populationStats['men'] ?? 0);
        $populationWomen = (int) ($populationStats['women'] ?? 0);
        $hasVillageCoordinates = is_numeric($village['office_latitude'] ?? null)
            && is_numeric($village['office_longitude'] ?? null);
        $villageLocationLabel = implode(', ', array_filter([
            $village['name'] ?? null,
            filled($village['district'] ?? null) ? 'Kec. '.$village['district'] : null,
            filled($village['regency'] ?? null) ? 'Kab. '.$village['regency'] : null,
        ]));
    @endphp
    @if ($heroEnabled)
        @php
            $districtName = trim((string) ($village['district'] ?? ''));
            $regencyName = trim((string) ($village['regency'] ?? ''));
            $provinceName = trim((string) ($village['province'] ?? ''));
        @endphp
        <section class="nextsid-pusako-hero nextsid-hero-slider card mb-3" role="region" aria-label="Identitas desa">
            <div class="nextsid-pusako-identity">
                @if (! empty($village['logo_path']))
                    <img src="{{ app(\App\Services\PublicWebpImages::class)->url($village['logo_path']) }}" alt="Lambang {{ $publicVillageName }}" class="nextsid-pusako-logo" width="112" height="112" decoding="async">
                @else
                    <span class="nextsid-pusako-logo-mark">{{ mb_substr($publicVillageName, 0, 1) }}</span>
                @endif
                <div>
                    <span>Website Resmi Pemerintah Desa</span>
                    <h1>{{ $publicVillageName }}</h1>
                    @if ($districtName !== '' || $regencyName !== '')
                        <p>
                            @if ($districtName !== '')Kec. {{ $districtName }}@endif
                            @if ($districtName !== '' && $regencyName !== ''), @endif
                            @if ($regencyName !== '')Kab. {{ $regencyName }}@endif
                            @if ($provinceName !== '')<br>Provinsi {{ $provinceName }}@endif
                        </p>
                    @endif
                </div>
            </div>
            <div class="nextsid-pusako-media" @if ($slides !== []) data-village-slider @endif>
                @if ($slides !== [])
                    @foreach ($slides as $index => $slide)
                        <article data-village-slide @if ($index > 0) hidden @endif>
                            @if ($slide['url'])<a href="{{ $slide['url'] }}">@endif
                            <img src="{{ $slide['image'] }}" alt="{{ $slide['title'] }}" @if ($index > 0) loading="lazy" @endif>
                            @if ($slide['url'])</a>@endif
                        </article>
                    @endforeach
                    @if (count($slides) > 1)
                        <div class="nextsid-pusako-controls">
                            <button type="button" data-village-slider-previous aria-label="Gambar sebelumnya">‹</button>
                            <span data-village-slider-status class="visually-hidden" aria-live="polite"></span>
                            <button type="button" data-village-slider-next aria-label="Gambar berikutnya">›</button>
                        </div>
                    @endif
                @elseif (! empty($heroStaticImage))
                    <img src="{{ app(\App\Services\PublicWebpImages::class)->url($heroStaticImage) }}" alt="Pemandangan {{ $publicVillageName }}">
                @elseif (! empty($village['office_photo_path']))
                    <img src="{{ app(\App\Services\PublicWebpImages::class)->url($village['office_photo_path']) }}" alt="Kantor {{ $publicVillageName }}">
                @else
                    <div class="nextsid-pusako-media-placeholder">{{ mb_substr($publicVillageName, 0, 1) }}</div>
                @endif
            </div>
        </section>
    @endif

    <section class="nextsid-superapp-grid" aria-label="Layanan dan informasi cepat">
        @foreach ($quickShortcuts->take($quickVisibleCount) as $index => $shortcut)
            <a class="nextsid-superapp-item" href="{{ $shortcut['href'] }}">
                <span class="nextsid-superapp-icon" data-icon="{{ $shortcut['icon'] }}" aria-hidden="true">
                    @include('partials.public-service-icon', ['iconName' => $shortcut['icon']])
                </span>
                <strong>{{ $shortcut['label'] }}</strong>
            </a>
        @endforeach
        @if ($quickShortcuts->count() > $quickVisibleCount)
            <button class="nextsid-superapp-item" type="button" data-superapp-more aria-haspopup="dialog" aria-expanded="false">
                <span class="nextsid-superapp-icon" aria-hidden="true">•••</span>
                <strong>Semua</strong>
            </button>
        @endif
    </section>

    @if ($eventBannerEnabled && $eventBanner)
        <section class="nextsid-event-banner" data-event-theme="{{ $eventBanner['theme'] }}" aria-label="{{ $eventBanner['name'] }}" data-event-countdown="{{ $eventBanner['date'] }}">
            @if (! empty($eventBannerImage))
                <img class="nextsid-event-banner-image" src="{{ app(\App\Services\PublicWebpImages::class)->url($eventBannerImage) }}" alt="" loading="lazy">
            @endif
            <div class="nextsid-event-banner-info">
                <span class="nextsid-event-banner-badge">{{ $eventBanner['category'] }}</span>
                <h2>{{ $eventBanner['name'] }}</h2>
                <p>{{ \Carbon\CarbonImmutable::parse($eventBanner['date'])->locale('id')->translatedFormat('l, j F Y') }}</p>
            </div>
            <div class="nextsid-event-countdown" data-event-countdown-units aria-label="Hitung mundur menuju hari perayaan">
                <div class="nextsid-event-time"><strong data-event-days>--</strong><span>Hari</span></div>
                <div class="nextsid-event-time"><strong data-event-hours>--</strong><span>Jam</span></div>
                <div class="nextsid-event-time"><strong data-event-minutes>--</strong><span>Menit</span></div>
                <div class="nextsid-event-time"><strong data-event-seconds>--</strong><span>Detik</span></div>
            </div>
        </section>
    @endif

    @if ($quickShortcuts->count() > $quickVisibleCount)
        <div class="nextsid-superapp-modal" data-superapp-modal hidden role="dialog" aria-modal="true" aria-label="Layanan lainnya">
            <div class="nextsid-superapp-modal-backdrop" data-superapp-close></div>
            <section class="nextsid-superapp-modal-panel">
                <div class="nextsid-superapp-modal-head">
                    <h2>Layanan & Informasi</h2>
                    <button type="button" data-superapp-close aria-label="Tutup">×</button>
                </div>
                <div class="nextsid-superapp-modal-grid">
                    @foreach ($quickShortcuts as $shortcut)
                        <a href="{{ $shortcut['href'] }}" class="nextsid-superapp-item">
                            <span class="nextsid-superapp-icon" aria-hidden="true">
                                @include('partials.public-service-icon', ['iconName' => $shortcut['icon']])
                            </span>
                            <strong>{{ $shortcut['label'] }}</strong>
                            <small>{{ $shortcut['subtitle'] }}</small>
                        </a>
                    @endforeach
                </div>
            </section>
        </div>
    @endif

    @if (! ($previewMode ?? false) && $populationTotal > 0)
        <section class="nextsid-data-strip stat-container statistikstyle denava-smart-stat" id="data-desa" aria-label="Ringkasan data desa">
            <article class="nextsid-stat-card">
                <span class="nextsid-stat-icon" aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'users'])</span>
                <div><span class="nextsid-data-label">Penduduk</span><strong>{{ number_format($populationTotal) }}</strong><small>jiwa aktif</small></div>
            </article>
            <article class="nextsid-stat-card">
                <span class="nextsid-stat-icon" aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'users'])</span>
                <div><span class="nextsid-data-label">Laki-laki</span><strong>{{ number_format($populationMen) }}</strong><small>{{ $populationTotal ? round($populationMen / $populationTotal * 100) : 0 }}% dari penduduk</small></div>
            </article>
            <article class="nextsid-stat-card">
                <span class="nextsid-stat-icon" aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'users'])</span>
                <div><span class="nextsid-data-label">Perempuan</span><strong>{{ number_format($populationWomen) }}</strong><small>{{ $populationTotal ? round($populationWomen / $populationTotal * 100) : 0 }}% dari penduduk</small></div>
            </article>
            <article class="nextsid-stat-card">
                <span class="nextsid-stat-icon" aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'building'])</span>
                <div><span class="nextsid-data-label">Keluarga</span><strong>{{ number_format($populationStats['families'] ?? 0) }}</strong><small>kepala keluarga</small></div>
            </article>
        </section>
    @endif

    @if ($galleries->isNotEmpty())
        <section class="nextsid-section" aria-labelledby="gallery-heading">
            <div class="nextsid-section-head">
                <div class="nextsid-section-title">
                    <span class="nextsid-section-icon" aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'image'])</span>
                    <div>
                        <span class="nextsid-section-kicker">Dokumentasi</span>
                        <h2 id="gallery-heading">Galeri Desa</h2>
                    </div>
                </div>
                <a href="{{ $publicPath }}/galeri">Semua galeri →</a>
            </div>
            <div class="nextsid-gallery-grid">
                @foreach ($galleries as $album)
                    @php
                        $cover = $album->coverImage;
                        $coverUrl = $cover?->image_path
                            ? app(\App\Services\PublicWebpImages::class)->url($cover->image_path)
                            : ($cover?->image_url ?: null);
                    @endphp
                    <a class="nextsid-gallery-card" href="{{ $publicPath }}/galeri/{{ $album->slug }}">
                        @if ($coverUrl)
                            <img src="{{ $coverUrl }}" alt="{{ $album->title }}" loading="lazy">
                        @else
                            <div class="nextsid-gallery-placeholder">G</div>
                        @endif
                        <span><strong>{{ $album->title }}</strong><small>{{ $album->active_images_count }} foto</small></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @php
        $pageArticles = method_exists($articles, 'getCollection')
            ? $articles->getCollection()
            : collect($articles);
    @endphp
    <section class="nextsid-section" aria-labelledby="news-heading">
        <div class="nextsid-section-head">
            <div class="nextsid-section-title">
                <span class="nextsid-section-icon" aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'newspaper'])</span>
                <div>
                    <span class="nextsid-section-kicker">Berita dan artikel</span>
                    <h2 id="news-heading">Berita Terbaru</h2>
                </div>
            </div>
            <a href="{{ $publicPath }}/artikel">Semua artikel →</a>
        </div>
        @if ($pageArticles->isNotEmpty())
            <div class="nextsid-news-feature-grid">
                @foreach ($pageArticles->take(2) as $article)
                    <article class="nextsid-news-feature-card">
                        <a class="nextsid-news-feature-media" href="{{ $publicPath }}/artikel/{{ $article->slug }}">
                            @if ($article->image_path)
                                <img src="{{ app(\App\Services\PublicWebpImages::class)->url($article->image_path) }}" alt="{{ $article->title }}" loading="lazy">
                            @else
                                <span class="nextsid-news-thumbnail-placeholder">{{ mb_substr($article->title, 0, 1) }}</span>
                            @endif
                        </a>
                        <div class="nextsid-article-body">
                            <span>{{ $article->category->name }} · {{ $article->published_at->format('d-m-Y') }}</span>
                            <h3><a href="{{ $publicPath }}/artikel/{{ $article->slug }}">{{ $article->title }}</a></h3>
                            @if ($article->excerpt)
                                <p>{{ \Illuminate\Support\Str::limit($article->excerpt, 180) }}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="nextsid-news-small-grid">
                @foreach ($pageArticles->slice(2, 4) as $article)
                    <article class="nextsid-news-small-card">
                        <a class="nextsid-news-small-media" href="{{ $publicPath }}/artikel/{{ $article->slug }}">
                            @if ($article->image_path)
                                <img src="{{ app(\App\Services\PublicWebpImages::class)->url($article->image_path) }}" alt="{{ $article->title }}" loading="lazy">
                            @else
                                <span class="nextsid-news-thumbnail-placeholder">{{ mb_substr($article->title, 0, 1) }}</span>
                            @endif
                        </a>
                        <div class="nextsid-news-small-body">
                            <small>{{ $article->category->name }} · {{ $article->published_at->format('d-m-Y') }}</small>
                            <h3><a href="{{ $publicPath }}/artikel/{{ $article->slug }}">{{ $article->title }}</a></h3>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="nextsid-news-small-grid nextsid-news-small-grid-last">
                @foreach ($pageArticles->slice(6, 4) as $article)
                    <article class="nextsid-news-small-card">
                        <a class="nextsid-news-small-media" href="{{ $publicPath }}/artikel/{{ $article->slug }}">
                            @if ($article->image_path)
                                <img src="{{ app(\App\Services\PublicWebpImages::class)->url($article->image_path) }}" alt="{{ $article->title }}" loading="lazy">
                            @else
                                <span class="nextsid-news-thumbnail-placeholder">{{ mb_substr($article->title, 0, 1) }}</span>
                            @endif
                        </a>
                        <div class="nextsid-news-small-body">
                            <small>{{ $article->category->name }} · {{ $article->published_at->format('d-m-Y') }}</small>
                            <h3><a href="{{ $publicPath }}/artikel/{{ $article->slug }}">{{ $article->title }}</a></h3>
                        </div>
                    </article>
                @endforeach
            </div>
            @if (method_exists($articles, 'links') && $articles->hasPages())
                <nav class="nextsid-news-pagination" aria-label="Navigasi halaman berita">
                    {{ $articles->links('pagination::bootstrap-5') }}
                </nav>
            @endif
        @else
            <p class="nextsid-empty-widget">Belum ada berita yang dipublikasikan.</p>
        @endif
    </section>

    @if (! ($previewMode ?? false) && is_array($smartInsightData ?? null))
        @include('partials.smart-insight-tabs')
    @endif

    <section class="nextsid-section nextsid-official-panel" aria-labelledby="aparatur-heading">
        <div class="nextsid-section-head">
            <div class="nextsid-section-title">
                <span class="nextsid-section-icon" aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'users'])</span>
                <h2 id="aparatur-heading">Aparatur Desa</h2>
            </div>
        </div>
        @if ($officials->isNotEmpty())
            <div class="nextsid-official-carousel is-paused"
                data-official-carousel
                data-autoplay="{{ ($officialSliderSettings['autoplay'] ?? true) ? 'true' : 'false' }}"
                data-interval="{{ (int) ($officialSliderSettings['interval_seconds'] ?? 5) }}">
                <div class="nextsid-official-viewport" data-official-viewport>
                    <div class="nextsid-official-track" data-official-track>
                        @foreach ($officials as $official)
                            <article class="nextsid-official-card" data-official-slide>
                                <div class="nextsid-official-photo-frame">
                                    @if ($official->photo_path)
                                        <img class="nextsid-official-photo" src="{{ app(\App\Services\PublicWebpImages::class)->url($official->photo_path) }}" alt="Foto {{ $official->display_name }}" loading="lazy">
                                    @else
                                        <div class="nextsid-official-avatar" aria-hidden="true">{{ mb_substr($official->display_name, 0, 1) }}</div>
                                    @endif
                                    <div class="nextsid-official-copy">
                                        <strong>{{ $official->display_name }}</strong>
                                        <span>{{ $official->position }}</span>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
                <div class="nextsid-official-controls" aria-label="Kontrol slider aparatur">
                    <span class="nextsid-official-count">{{ $officials->count() }} aparatur</span>
                    <button class="nextsid-carousel-button" type="button" data-official-previous aria-label="Aparatur sebelumnya">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    </button>
                    <button class="nextsid-carousel-button" type="button" data-official-play aria-label="Putar slider aparatur">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m8 5 11 7-11 7z"/></svg>
                    </button>
                    <button class="nextsid-carousel-button" type="button" data-official-pause aria-label="Jeda slider aparatur">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 5v14M16 5v14"/></svg>
                    </button>
                    <button class="nextsid-carousel-button" type="button" data-official-next aria-label="Aparatur berikutnya">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    </button>
                </div>
            </div>
        @else
            <p class="nextsid-empty-widget">Data aparatur desa belum ditambahkan.</p>
        @endif
    </section>

    <section class="nextsid-section" aria-labelledby="pembangunan-heading">
        <div class="nextsid-section-head">
            <div class="nextsid-section-title">
                <span class="nextsid-section-icon" aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'construction'])</span>
                <div>
                    <span class="nextsid-section-kicker">Kemajuan Desa</span>
                    <h2 id="pembangunan-heading">Pembangunan Desa</h2>
                </div>
            </div>
            <a class="btn btn-outline-primary btn-sm" href="{{ $publicPath }}/pembangunan">Lihat semua</a>
        </div>
        @if ($developments->isNotEmpty())
            <div class="nextsid-development-grid">
                @foreach ($developments as $project)
                    @php
                        $projectMetadata = is_array($project->metadata) ? $project->metadata : [];
                        $projectPhoto = $projectMetadata['foto'] ?? data_get($projectMetadata, 'dokumentasi.0.gambar');
                    @endphp
                    <article class="nextsid-development-card">
                        @if ($projectPhoto)
                            <img class="nextsid-development-image" src="{{ app(\App\Services\PublicWebpImages::class)->url($projectPhoto) }}" alt="Dokumentasi {{ $project->title }}" loading="lazy" decoding="async">
                        @else
                            <div class="nextsid-development-image nextsid-development-placeholder" aria-hidden="true">
                                @include('partials.public-service-icon', ['iconName' => 'construction'])
                            </div>
                        @endif
                        <div class="nextsid-development-card-body">
                            <div class="nextsid-development-card-meta">
                                <span>{{ $projectMetadata['tahun_anggaran'] ?? $project->record_date?->format('Y') }}</span>
                                @if (! empty($projectMetadata['lokasi']))<span>{{ $projectMetadata['lokasi'] }}</span>@endif
                            </div>
                            <h3>{{ $project->title }}</h3>
                            @if ($project->description)<p>{{ \Illuminate\Support\Str::limit(strip_tags($project->description), 120) }}</p>@endif
                            @if ((int) ($projectMetadata['anggaran'] ?? 0) > 0)
                                <strong class="nextsid-development-budget">Rp {{ number_format((int) $projectMetadata['anggaran'], 0, ',', '.') }}</strong>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <p class="nextsid-empty-widget">Data pembangunan belum tersedia.</p>
        @endif
    </section>

    @if (($lapakEnabled ?? true))
    <section class="nextsid-section" aria-labelledby="lapak-heading">
        <div class="nextsid-section-head">
            <div class="nextsid-section-title">
                <span class="nextsid-section-icon" aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'store'])</span>
                <div>
                    <span class="nextsid-section-kicker">Produk Warga</span>
                    <h2 id="lapak-heading">Lapak Warga</h2>
                </div>
            </div>
            <a class="btn btn-outline-primary btn-sm nextsid-market-more" href="{{ $publicPath }}/lapak">Cek produk lainnya</a>
        </div>
        @if ($lapakProducts->isNotEmpty())
            <div class="nextsid-market-grid">
                @foreach ($lapakProducts as $product)
                    @php
                        $productMetadata = is_array($product->metadata) ? $product->metadata : [];
                    @endphp
                    <article class="nextsid-market-card">
                        @if (! empty($productMetadata['image_path']))
                            <img src="{{ app(\App\Services\PublicWebpImages::class)->url($productMetadata['image_path']) }}" alt="{{ $product->title }}" loading="lazy">
                        @else
                            <div class="nextsid-market-placeholder" aria-hidden="true">L</div>
                        @endif
                        <div class="nextsid-market-details">
                            <h3><a href="{{ $publicPath }}/lapak/{{ $product->id }}">{{ $product->title }}</a></h3>
                            @if (is_numeric($productMetadata['price'] ?? null))
                                <strong>Rp {{ number_format((float) $productMetadata['price'], 0, ',', '.') }}<small> / {{ $productMetadata['unit'] ?? 'produk' }}</small></strong>
                            @endif
                            @if ($product->resident && filter_var($productMetadata['publish_seller_name'] ?? false, FILTER_VALIDATE_BOOLEAN))
                                <small class="nextsid-market-seller">Pelapak: {{ $product->resident->name }}</small>
                            @endif
                            <div class="nextsid-market-card-actions">
                                <a class="nextsid-market-action nextsid-market-action-detail" href="{{ $publicPath }}/lapak/{{ $product->id }}">Detail</a>
                                @if ($product->whatsappUrl())
                                    <a class="nextsid-market-action nextsid-market-action-chat" href="{{ $product->whatsappUrl() }}" target="_blank" rel="noopener noreferrer">Chat</a>
                                @endif
                                @if ($product->mapUrl($village['name']))
                                    <a class="nextsid-market-action nextsid-market-action-map" href="{{ $product->mapUrl($village['name']) }}" target="_blank" rel="noopener noreferrer">Peta</a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <p class="nextsid-empty-widget">Belum ada produk warga yang ditampilkan.</p>
        @endif
    </section>
    @endif

    <section class="nextsid-info-widgets" aria-label="Informasi waktu dan kondisi wilayah">
        <article class="nextsid-info-widget nextsid-prayer-widget">
            <div class="nextsid-info-widget-heading">
                <span class="nextsid-info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V10l7-7 7 7v11"/><path d="M9 21v-6h6v6"/></svg>
                </span>
                <div><h2>Waktu Sholat</h2><small>{{ $villageLocationLabel }}</small></div>
            </div>
            @if ($hasVillageCoordinates)
                <div class="nextsid-prayer-compact" data-prayer-widget data-latitude="{{ $village['office_latitude'] }}" data-longitude="{{ $village['office_longitude'] }}">
                    @foreach (['Subuh' => 'subuh', 'Dzuhur' => 'dzuhur', 'Ashar' => 'ashar', 'Maghrib' => 'maghrib', 'Isya' => 'isya'] as $name => $key)
                        <div><span>{{ $name }}</span><strong data-prayer-time="{{ $key }}">--:--</strong></div>
                    @endforeach
                    <small class="nextsid-prayer-error" data-prayer-error hidden></small>
                </div>
            @else
                <p class="nextsid-info-unavailable">Atur koordinat kantor pada Identitas Desa.</p>
            @endif
        </article>
        <article class="nextsid-info-widget nextsid-weather-widget">
            <div class="nextsid-info-widget-heading">
                <span class="nextsid-info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="8" r="3"/><path d="M8 2v1M2 8h1M4 4l.7.7M20 14a4 4 0 0 0-3.9-4.5A6 6 0 0 0 4 12a4 4 0 0 0 0 8h12a4 4 0 0 0 4-4z"/></svg>
                </span>
                <div><h2>Cuaca</h2><small>{{ $villageLocationLabel }}</small></div>
            </div>
            @if ($hasVillageCoordinates)
                <div class="nextsid-info-reading" data-weather-widget data-latitude="{{ $village['office_latitude'] }}" data-longitude="{{ $village['office_longitude'] }}" data-location-label="{{ $villageLocationLabel }}">
                    <strong data-weather-temp>--°</strong>
                    <div><span data-weather-label>Memuat cuaca...</span><small data-weather-detail>Data lokasi desa</small></div>
                </div>
            @else
                <p class="nextsid-info-unavailable">Atur koordinat kantor pada Identitas Desa.</p>
            @endif
        </article>
        <article class="nextsid-info-widget nextsid-air-quality-widget">
            <div class="nextsid-info-widget-heading">
                <span class="nextsid-info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8h12a3 3 0 1 0-3-3"/><path d="M2 12h17a2 2 0 1 1-2 2"/><path d="M4 16h8a3 3 0 1 1-3 3"/></svg>
                </span>
                <div><h2>Kualitas Udara</h2><small>{{ $villageLocationLabel }}</small></div>
            </div>
            @if ($hasVillageCoordinates)
                <div class="nextsid-air-reading" data-air-quality-widget data-latitude="{{ $village['office_latitude'] }}" data-longitude="{{ $village['office_longitude'] }}">
                    <strong data-air-quality-label>Memuat kualitas udara...</strong>
                    <span><span data-air-quality-aqi>--</span> AQI</span>
                    <small>PM2.5 <span data-air-quality-pm>--</span> µg/m³</small>
                </div>
            @else
                <p class="nextsid-info-unavailable">Atur koordinat kantor pada Identitas Desa.</p>
            @endif
        </article>
    </section>

    @if (! ($previewMode ?? false))
    <section class="nextsid-finance-widget-row nextsid-transparency-widget" aria-label="Transparansi anggaran">
        <div class="nextsid-info-widget">
            <div class="nextsid-info-widget-heading">
                <span class="nextsid-info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h18v13H3z"/><path d="M3 11h18M7 4v6M17 4v6"/><path d="m8 16 2 2 5-5"/></svg>
                </span>
                <h2>Transparansi Anggaran</h2>
            </div>
            @php
                $displayFinanceYears = $financeYears->isNotEmpty()
                    ? $financeYears
                    : collect([now()->year => collect()]);
            @endphp
            @if ($displayFinanceYears->isNotEmpty())
                <div class="nextsid-finance-years" role="group" aria-label="Pilih tahun anggaran">
                    @foreach ($displayFinanceYears as $year => $yearItems)
                        <button class="nextsid-finance-year" type="button" data-finance-year-button="{{ $year }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $year }}</button>
                    @endforeach
                </div>
                @foreach ($displayFinanceYears as $year => $yearItems)
                    @php
                        $financeByCategory = collect($yearItems->groupBy(fn ($item) => data_get($item->metadata, 'category', $item->title))->all());
                        $orderedFinanceCategories = collect(['Pendapatan', 'Belanja', 'Pembiayaan'])
                            ->mapWithKeys(fn ($category) => [$category => $financeByCategory->get($category, collect())])
                            ->union($financeByCategory->except(['Pendapatan', 'Belanja', 'Pembiayaan'])->sortKeys());
                    @endphp
                    <div class="nextsid-finance-grid" data-finance-year-panel="{{ $year }}" @if (! $loop->first) hidden @endif>
                        <article class="nextsid-finance-card">
                            <strong>APBDes {{ $year }} Pelaksanaan</strong>
                            @foreach ($orderedFinanceCategories as $financeCategory => $categoryItems)
                                @php
                                    $budget = $categoryItems->sum(fn ($item) => (float) data_get($item->metadata, 'budget', 0));
                                    $realization = $categoryItems->sum(fn ($item) => (float) data_get($item->metadata, 'realization', 0));
                                    $realizationPercent = $budget > 0 ? max(0, $realization / $budget * 100) : 0;
                                @endphp
                                <div class="nextsid-finance-breakdown">
                                    <div><span>{{ $financeCategory }}</span></div>
                                    <div class="nextsid-finance-breakdown-amounts">
                                        <div><small>Realisasi</small><b>Rp {{ number_format($realization, 0, ',', '.') }}</b></div>
                                        <div><small>Anggaran</small><b>Rp {{ number_format($budget, 0, ',', '.') }}</b></div>
                                    </div>
                                    <div class="nextsid-finance-progress-row">
                                        <div class="nextsid-finance-progress" role="progressbar" aria-label="Realisasi {{ $financeCategory }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ (int) round(min(100, $realizationPercent)) }}">
                                            <span style="width: {{ min(100, $realizationPercent) }}%"></span>
                                        </div>
                                        <small>{{ number_format($realizationPercent, 2, ',', '.') }}%</small>
                                    </div>
                                </div>
                            @endforeach
                        </article>
                        @foreach (['Pendapatan' => 'Pendapatan', 'Belanja' => 'Pembelanjaan'] as $financeCategory => $financeTitle)
                            @php
                                $categoryItems = $financeByCategory->get($financeCategory, collect());
                                $budget = $categoryItems->sum(fn ($item) => (float) data_get($item->metadata, 'budget', 0));
                                $realization = $categoryItems->sum(fn ($item) => (float) data_get($item->metadata, 'realization', 0));
                                $realizationPercent = $budget > 0 ? max(0, $realization / $budget * 100) : 0;
                            @endphp
                            <article class="nextsid-finance-card">
                                <strong>APBDes {{ $year }} {{ $financeTitle }}</strong>
                                <div class="nextsid-finance-summary-line"><small>Realisasi</small><b>Rp {{ number_format($realization, 0, ',', '.') }}</b></div>
                                <div class="nextsid-finance-summary-line"><small>Anggaran</small><b>Rp {{ number_format($budget, 0, ',', '.') }}</b></div>
                                <div class="nextsid-finance-progress-row">
                                    <div class="nextsid-finance-progress" role="progressbar" aria-label="Realisasi {{ $financeTitle }} {{ $year }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ (int) round(min(100, $realizationPercent)) }}">
                                        <span style="width: {{ min(100, $realizationPercent) }}%"></span>
                                    </div>
                                    <small>{{ number_format($realizationPercent, 2, ',', '.') }}%</small>
                                </div>
                                @if ($categoryItems->isEmpty())
                                    <p class="nextsid-finance-empty">Data {{ strtolower($financeTitle) }} belum tersedia.</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endforeach
            @endif
        </div>
    </section>
    @endif


    @if ($slides !== [])
        <script>
            (() => {
                const slider = document.querySelector('[data-village-slider]');
                if (!slider) return;
                const slides = Array.from(slider.querySelectorAll('[data-village-slide]'));
                if (slides.length < 2) return;
                let active = 0;
                let timer;
                const status = slider.querySelector('[data-village-slider-status]');
                const show = (index) => {
                    active = (index + slides.length) % slides.length;
                    slides.forEach((slide, i) => {
                        const selected = i === active;
                        slide.hidden = !selected;
                        slide.setAttribute('aria-hidden', String(!selected));
                    });
                    if (status) status.textContent = `Gambar ${active + 1} dari ${slides.length}`;
                };
                const stop = () => window.clearInterval(timer);
                const start = () => {
                    stop();
                    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                        timer = window.setInterval(() => show(active + 1), 6500);
                    }
                };
                slider.querySelector('[data-village-slider-previous]')?.addEventListener('click', () => { show(active - 1); start(); });
                slider.querySelector('[data-village-slider-next]')?.addEventListener('click', () => { show(active + 1); start(); });
                slider.addEventListener('mouseenter', stop);
                slider.addEventListener('mouseleave', start);
                document.addEventListener('visibilitychange', () => document.hidden ? stop() : start());
                start();
            })();
        </script>
    @endif
    @if ($eventBannerEnabled && $eventBanner)
        <script>
            (() => {
                const banner = document.querySelector('[data-event-countdown]');
                const countdown = banner?.querySelector('[data-event-countdown-units]');
                if (!banner || !countdown) return;

                const target = new Date(`${banner.dataset.eventCountdown}T00:00:00`).getTime();
                let timer;
                const update = () => {
                    const remaining = target - Date.now();
                    if (remaining <= 0) {
                        countdown.innerHTML = '<div class="nextsid-event-celebration-message" role="status">Selamat memperingati!</div>';
                        window.clearInterval(timer);
                        return;
                    }

                    const values = {
                        days: Math.floor(remaining / 86400000),
                        hours: Math.floor((remaining / 3600000) % 24),
                        minutes: Math.floor((remaining / 60000) % 60),
                        seconds: Math.floor((remaining / 1000) % 60),
                    };
                    for (const [unit, value] of Object.entries(values)) {
                        const output = banner.querySelector(`[data-event-${unit}]`);
                        if (output) output.textContent = String(value).padStart(2, '0');
                    }
                };

                update();
                timer = window.setInterval(update, 1000);
            })();
        </script>
    @endif
@endsection

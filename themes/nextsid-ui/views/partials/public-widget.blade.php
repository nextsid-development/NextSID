<div>
    <section class="nextsid-widget-card card h-100">
        <div class="card-header"><h2 class="card-title">{{ $widgetTitle ?? $widget->title }}</h2></div>
        <div class="card-body">
            @if ($widget->widget_type === 'custom')
                @if ($widget->image_path)
                    <img class="img-fluid rounded mb-3" src="{{ app(\App\Services\PublicWebpImages::class)->url($widget->image_path) }}" alt="{{ $widget->title }}" loading="lazy">
                @endif
                @if ($widget->content)
                    <p class="mb-0" style="white-space: pre-wrap">{{ $widget->content }}</p>
                @endif
            @elseif ($widget->widget_key === 'menu_kategori')
                <ul class="list-unstyled mb-0">
                    @foreach ($data as $category)
                        <li class="mb-2">
                            <a href="{{ rtrim((string) request()->attributes->get('village_home_path'), '/') }}/artikel?kategori={{ urlencode($category->slug) }}">{{ $category->name }}</a>
                            @if ($category->children->isNotEmpty())
                                <ul class="mt-1">
                                    @foreach ($category->children as $child)
                                        <li><a href="{{ rtrim((string) request()->attributes->get('village_home_path'), '/') }}/artikel?kategori={{ urlencode($child->slug) }}">{{ $child->name }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @elseif ($widget->widget_key === 'statistik')
                <div class="d-flex align-items-center gap-3">
                    <span class="avatar bg-blue-lt">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </span>
                    <div><div class="h2 mb-0">{{ number_format($data['resident_count'], 0, ',', '.') }}</div><div class="text-secondary">Data penduduk</div></div>
                </div>
            @elseif ($widget->widget_key === 'statistik_pengunjung')
                <div class="d-flex align-items-center gap-3">
                    <span class="avatar bg-green-lt" aria-hidden="true">#</span>
                    <div><div class="h2 mb-0">{{ number_format($data['visitor_count'], 0, ',', '.') }}</div><div class="text-secondary">Kunjungan portal</div></div>
                </div>
            @elseif ($widget->widget_key === 'arsip_artikel')
                <ul class="list-unstyled mb-0">
                    @foreach ($data as $archive)
                        <li class="d-flex justify-content-between py-1"><span>{{ $archive['label'] }}</span><span class="text-secondary">{{ $archive['count'] }}</span></li>
                    @endforeach
                </ul>
            @elseif ($widget->widget_key === 'galeri')
                <div class="d-flex flex-column gap-3">
                    @foreach ($data as $album)
                        <a class="d-flex align-items-center gap-3 text-reset text-decoration-none" href="{{ rtrim((string) request()->attributes->get('village_home_path'), '/') }}/galeri/{{ $album->slug }}">
                            @if ($album->coverImage)
                                <img class="rounded object-fit-cover" src="{{ $album->coverImage->image_path ? app(\App\Services\PublicWebpImages::class)->url($album->coverImage->image_path) : $album->coverImage->image_url }}" alt="" width="64" height="48" loading="lazy">
                            @endif
                            <span><span class="d-block fw-medium">{{ $album->title }}</span><span class="small text-secondary">{{ $album->active_images_count }} foto</span></span>
                        </a>
                    @endforeach
                </div>
            @elseif ($widget->widget_key === 'aparatur_desa')
                <ul class="list-unstyled mb-0">
                    @foreach ($data as $official)
                        <li class="d-flex align-items-center gap-2 py-2">
                            <span class="avatar avatar-sm bg-blue-lt">{{ mb_substr($official->display_name, 0, 1) }}</span>
                            <span>
                                @if ($widget->settings['show_overlay'] ?? true)
                                    <span class="d-block fw-medium">{{ $official->display_name }}</span>
                                    <span class="small text-secondary">{{ $official->position }}</span>
                                @else
                                    <span class="fw-medium">{{ $official->position }}</span>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            @elseif (in_array($widget->widget_key, ['peta_wilayah_desa', 'peta_lokasi_kantor'], true))
                @if (! empty($data['latitude']) && ! empty($data['longitude']))
                    <iframe
                        class="nextsid-widget-map w-100"
                        title="{{ $widget->title }}"
                        src="https://www.openstreetmap.org/export/embed.html?bbox={{ $data['longitude']-0.008 }}%2C{{ $data['latitude']-0.008 }}%2C{{ $data['longitude']+0.008 }}%2C{{ $data['latitude']+0.008 }}&amp;layer=mapnik&amp;marker={{ $data['latitude'] }}%2C{{ $data['longitude'] }}"
                        loading="lazy"
                    ></iframe>
                @else
                    <p class="text-secondary mb-0">Lokasi belum dikonfigurasi oleh administrator desa.</p>
                @endif
            @elseif ($widget->widget_key === 'waktu_shalat')
                <div data-prayer-widget data-latitude="{{ $data['latitude'] }}" data-longitude="{{ $data['longitude'] }}">
                    <div class="nextsid-prayer-grid">
                        @foreach (['Subuh' => '--:--', 'Dzuhur' => '--:--', 'Ashar' => '--:--', 'Maghrib' => '--:--', 'Isya' => '--:--'] as $name => $time)
                            <article><span>{{ $name }}</span><strong data-prayer-time="{{ strtolower($name) }}">{{ $time }}</strong></article>
                        @endforeach
                    </div>
                </div>
            @elseif ($widget->widget_key === 'cuaca')
                <div data-weather-widget data-latitude="{{ $data['latitude'] }}" data-longitude="{{ $data['longitude'] }}">
                    <div class="nextsid-weather-main">
                        <strong class="nextsid-weather-temp" data-weather-temp>--°</strong>
                        <div>
                            <strong data-weather-label>Memuat cuaca...</strong>
                            <div class="text-secondary small" data-weather-detail>Data BMKG/Open-Meteo</div>
                        </div>
                    </div>
                </div>
            @elseif ($widget->widget_key === 'agenda')
                <div class="nextsid-widget-list">
                    @foreach ($data as $agenda)
                        <article>
                            <div>
                                <strong class="d-block">{{ $agenda['title'] }}</strong>
                                @if (! empty($agenda['description']))<small class="text-secondary">{{ $agenda['description'] }}</small>@endif
                            </div>
                            @if (! empty($agenda['date']))<small class="text-secondary text-nowrap">{{ $agenda['date'] }}</small>@endif
                        </article>
                    @endforeach
                </div>
            @elseif ($widget->widget_key === 'keuangan')
                <div class="nextsid-widget-list">
                    @foreach ($data as $finance)
                        <article>
                            <div>
                                <strong class="d-block">{{ $finance['title'] }}</strong>
                                @if (! empty($finance['description']))<small class="text-secondary">{{ $finance['description'] }}</small>@endif
                            </div>
                            @if (! empty($finance['amount']))<strong class="text-nowrap">{{ $finance['amount'] }}</strong>@endif
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</div>

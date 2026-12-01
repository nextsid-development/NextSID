<section class="nextsid-smart-insight" aria-labelledby="smart-insight-heading" data-smart-insight>
    <header class="nextsid-smart-insight-header">
        <div class="nextsid-smart-insight-title">
            <span class="nextsid-smart-insight-icon" aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'chart'])</span>
            <div>
                <span class="nextsid-smart-insight-kicker">SMART INSIGHT</span>
                <h2 id="smart-insight-heading">Ringkasan informasi desa</h2>
            </div>
        </div>
        <span class="nextsid-smart-insight-date">Data saat ini · {{ $smartInsightData['date'] }}</span>
    </header>

    <div class="nextsid-smart-insight-tabs" role="tablist" aria-label="Kategori ringkasan desa" data-smart-insight-tabs>
        <button class="nextsid-smart-insight-tab active" id="smart-tab-population" type="button" role="tab" aria-selected="true" aria-controls="smart-panel-population" tabindex="0" data-smart-insight-tab>
            <span aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'users'])</span> Kependudukan
        </button>
        <button class="nextsid-smart-insight-tab" id="smart-tab-lapak" type="button" role="tab" aria-selected="false" aria-controls="smart-panel-lapak" tabindex="-1" data-smart-insight-tab>
            <span aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'store'])</span> Lapak Warga
        </button>
        <button class="nextsid-smart-insight-tab" id="smart-tab-visitors" type="button" role="tab" aria-selected="false" aria-controls="smart-panel-visitors" tabindex="-1" data-smart-insight-tab>
            <span aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'chart'])</span> Pengunjung
        </button>
        <button class="nextsid-smart-insight-tab" id="smart-tab-articles" type="button" role="tab" aria-selected="false" aria-controls="smart-panel-articles" tabindex="-1" data-smart-insight-tab>
            <span aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'newspaper'])</span> Berita / Artikel
        </button>
        <button class="nextsid-smart-insight-tab" id="smart-tab-village" type="button" role="tab" aria-selected="false" aria-controls="smart-panel-village" tabindex="-1" data-smart-insight-tab>
            <span aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'building'])</span> Informasi Desa
        </button>
        <button class="nextsid-smart-insight-tab" id="smart-tab-application" type="button" role="tab" aria-selected="false" aria-controls="smart-panel-application" tabindex="-1" data-smart-insight-tab>
            <span aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'target'])</span> Aplikasi
        </button>
        <button class="nextsid-smart-insight-tab" id="smart-tab-login" type="button" role="tab" aria-selected="false" aria-controls="smart-panel-login" tabindex="-1" data-smart-insight-tab>
            <span aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'globe'])</span> Halaman Login
        </button>
    </div>

    <div class="nextsid-smart-insight-panels">
        <section class="nextsid-smart-insight-panel" id="smart-panel-population" role="tabpanel" aria-labelledby="smart-tab-population" tabindex="0" data-smart-insight-panel>
            <div class="nextsid-smart-insight-panel-heading"><h3>Ringkasan Kependudukan</h3></div>
            @if (is_array($smartInsightData['population']))
                @php($population = $smartInsightData['population'])
                <div class="nextsid-smart-insight-metrics">
                    <article class="nextsid-smart-insight-card nextsid-smart-insight-card-total">
                        <span class="nextsid-smart-insight-card-label">Total penduduk aktif</span>
                        <strong>{{ number_format($population['total'], 0, ',', '.') }}</strong>
                        <small>Jiwa tercatat</small>
                    </article>
                    <article class="nextsid-smart-insight-card">
                        <span class="nextsid-smart-insight-card-label">Usia produktif</span>
                        <strong>{{ number_format($population['productive_percent'], 1, ',', '.') }}<small>%</small></strong>
                        <small>{{ number_format($population['productive'], 0, ',', '.') }} jiwa · 15–64 tahun</small>
                    </article>
                    <article class="nextsid-smart-insight-card">
                        <span class="nextsid-smart-insight-card-label">Lansia</span>
                        <strong>{{ number_format($population['elderly_percent'], 1, ',', '.') }}<small>%</small></strong>
                        <small>{{ number_format($population['elderly'], 0, ',', '.') }} jiwa · 65 tahun ke atas</small>
                    </article>
                    <article class="nextsid-smart-insight-card">
                        <span class="nextsid-smart-insight-card-label">Anak-anak</span>
                        <strong>{{ number_format($population['children'], 0, ',', '.') }}</strong>
                        <small>Jiwa · usia 0–14 tahun</small>
                    </article>
                </div>

                <div class="nextsid-smart-insight-panel-footer">
                    <div class="nextsid-smart-insight-distribution">
                        <div class="nextsid-smart-insight-distribution-head">
                            <strong>Komposisi penduduk</strong>
                            <span>{{ number_format($population['unclassified'], 0, ',', '.') }} usia belum tercatat</span>
                        </div>
                        <div class="nextsid-smart-insight-gender-bar" role="img" aria-label="Laki-laki {{ number_format($population['men_percent'], 1, ',', '.') }} persen, perempuan {{ number_format($population['women_percent'], 1, ',', '.') }} persen">
                            <span class="nextsid-smart-insight-men" style="width: {{ $population['men_percent'] }}%"></span>
                            <span class="nextsid-smart-insight-women" style="width: {{ $population['women_percent'] }}%"></span>
                        </div>
                        <div class="nextsid-smart-insight-legend">
                            <span><i class="nextsid-smart-insight-dot nextsid-smart-insight-dot-men"></i>Laki-laki <strong>{{ number_format($population['men'], 0, ',', '.') }}</strong></span>
                            <span><i class="nextsid-smart-insight-dot nextsid-smart-insight-dot-women"></i>Perempuan <strong>{{ number_format($population['women'], 0, ',', '.') }}</strong></span>
                        </div>
                    </div>
                    <p class="nextsid-smart-insight-note">Ringkasan dihitung dari data penduduk aktif yang tersedia.</p>
                </div>
            @else
                <p class="nextsid-smart-insight-empty">Data kependudukan belum tersedia.</p>
            @endif
        </section>

        <section class="nextsid-smart-insight-panel" id="smart-panel-lapak" role="tabpanel" aria-labelledby="smart-tab-lapak" tabindex="0" data-smart-insight-panel>
            <div class="nextsid-smart-insight-panel-heading"><h3>Ringkasan Lapak Warga</h3></div>
            <div class="nextsid-smart-insight-metrics nextsid-smart-insight-metrics-three">
                <article class="nextsid-smart-insight-card nextsid-smart-insight-card-total">
                    <span class="nextsid-smart-insight-card-label">Produk aktif</span>
                    <strong>{{ number_format($smartInsightData['lapak']['products'], 0, ',', '.') }}</strong>
                    <small>Produk yang tampil di Lapak Warga</small>
                </article>
                <article class="nextsid-smart-insight-card">
                    <span class="nextsid-smart-insight-card-label">Warga pelapak</span>
                    <strong>{{ number_format($smartInsightData['lapak']['sellers'], 0, ',', '.') }}</strong>
                    <small>Profil penduduk yang terhubung</small>
                </article>
                <article class="nextsid-smart-insight-card">
                    <span class="nextsid-smart-insight-card-label">Kategori produk</span>
                    <strong>{{ number_format($smartInsightData['lapak']['category_count'], 0, ',', '.') }}</strong>
                    <small>Kategori dengan produk aktif</small>
                </article>
            </div>
            <div class="nextsid-smart-insight-detail-grid">
                <div class="nextsid-smart-insight-detail-card">
                    <h3>Kategori Lapak</h3>
                    @if (count($smartInsightData['lapak']['categories']))
                        @php($maxLapakCategory = max(collect($smartInsightData['lapak']['categories'])->max('count'), 1))
                        <ul class="nextsid-smart-insight-bars">
                            @foreach ($smartInsightData['lapak']['categories'] as $category)
                                <li>
                                    <div><span>{{ $category['name'] }}</span><strong>{{ number_format($category['count'], 0, ',', '.') }}</strong></div>
                                    <span class="nextsid-smart-insight-track"><i style="width: {{ $category['count'] / $maxLapakCategory * 100 }}%"></i></span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="nextsid-smart-insight-empty">{{ $smartInsightData['lapak']['available'] ? 'Belum ada produk Lapak Warga yang aktif.' : 'Modul Lapak Warga belum diaktifkan.' }}</p>
                    @endif
                </div>
                <div class="nextsid-smart-insight-detail-card nextsid-smart-insight-highlight">
                    <span class="nextsid-smart-insight-card-label">Produk terhubung ke warga</span>
                    <strong>{{ number_format($smartInsightData['lapak']['linked_products'], 0, ',', '.') }}<small>produk</small></strong>
                    <p>Produk pelapak dihitung dari data yang aktif dan dipublikasikan.</p>
                    @if ($smartInsightData['lapak']['available'])
                        <a class="nextsid-smart-insight-action" href="{{ $publicPath }}/lapak">Jelajahi Lapak Warga <span aria-hidden="true">→</span></a>
                    @endif
                </div>
            </div>
        </section>

        <section class="nextsid-smart-insight-panel" id="smart-panel-visitors" role="tabpanel" aria-labelledby="smart-tab-visitors" tabindex="0" data-smart-insight-panel>
            <div class="nextsid-smart-insight-panel-heading"><h3>Ringkasan Pengunjung</h3></div>
            <div class="nextsid-smart-insight-metrics nextsid-smart-insight-metrics-three">
                <article class="nextsid-smart-insight-card nextsid-smart-insight-card-total">
                    <span class="nextsid-smart-insight-card-label">Hari ini</span>
                    <strong>{{ number_format($smartInsightData['visitors']['today'], 0, ',', '.') }}</strong>
                    <small>Kunjungan sesi publik</small>
                </article>
                <article class="nextsid-smart-insight-card">
                    <span class="nextsid-smart-insight-card-label">Kemarin</span>
                    <strong>{{ number_format($smartInsightData['visitors']['yesterday'], 0, ',', '.') }}</strong>
                    <small>Kunjungan sesi publik</small>
                </article>
                <article class="nextsid-smart-insight-card">
                    <span class="nextsid-smart-insight-card-label">7 hari terakhir</span>
                    <strong>{{ number_format($smartInsightData['visitors']['week'], 0, ',', '.') }}</strong>
                    <small>Total kunjungan sesi publik</small>
                </article>
            </div>
            <div class="nextsid-smart-insight-detail-grid">
                <div class="nextsid-smart-insight-detail-card">
                    <h3>Aktivitas kunjungan</h3>
                    @php($weekVisits = max($smartInsightData['visitors']['week'], 1))
                    <ul class="nextsid-smart-insight-bars">
                        @foreach ([
                            ['label' => 'Hari ini', 'count' => $smartInsightData['visitors']['today']],
                            ['label' => 'Kemarin', 'count' => $smartInsightData['visitors']['yesterday']],
                            ['label' => '7 hari', 'count' => $smartInsightData['visitors']['week']],
                        ] as $visitorPeriod)
                            <li>
                                <div><span>{{ $visitorPeriod['label'] }}</span><strong>{{ number_format($visitorPeriod['count'], 0, ',', '.') }}</strong></div>
                                <span class="nextsid-smart-insight-track"><i style="width: {{ min(100, $visitorPeriod['count'] / $weekVisits * 100) }}%"></i></span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="nextsid-smart-insight-detail-card nextsid-smart-insight-privacy">
                    <h3>Privasi pengunjung</h3>
                    <p>Statistik dicatat secara agregat. IP, browser, sistem operasi, URL perujuk, dan lokasi pengunjung tidak dikumpulkan atau ditampilkan.</p>
                    <small>{{ $smartInsightData['visitors']['available'] ? 'Satu kunjungan dihitung per sesi desa per hari.' : 'Data statistik kunjungan belum tersedia.' }}</small>
                </div>
            </div>
        </section>

        <section class="nextsid-smart-insight-panel" id="smart-panel-articles" role="tabpanel" aria-labelledby="smart-tab-articles" tabindex="0" data-smart-insight-panel>
            <div class="nextsid-smart-insight-panel-heading"><h3>Ringkasan Berita / Artikel</h3></div>
            <div class="nextsid-smart-insight-metrics nextsid-smart-insight-metrics-three">
                <article class="nextsid-smart-insight-card nextsid-smart-insight-card-total">
                    <span class="nextsid-smart-insight-card-label">Artikel terbit</span>
                    <strong>{{ number_format($smartInsightData['articles']['published'], 0, ',', '.') }}</strong>
                    <small>Artikel publik yang tersedia</small>
                </article>
                <article class="nextsid-smart-insight-card">
                    <span class="nextsid-smart-insight-card-label">Kategori aktif</span>
                    <strong>{{ number_format($smartInsightData['articles']['category_count'], 0, ',', '.') }}</strong>
                    <small>Kategori berita publik</small>
                </article>
                <article class="nextsid-smart-insight-card">
                    <span class="nextsid-smart-insight-card-label">Komentar disetujui</span>
                    <strong>{{ number_format($smartInsightData['articles']['approved_comments'], 0, ',', '.') }}</strong>
                    <small>{{ number_format($smartInsightData['articles']['comment_enabled_articles'], 0, ',', '.') }} artikel membuka komentar</small>
                </article>
            </div>
            <div class="nextsid-smart-insight-detail-grid">
                <div class="nextsid-smart-insight-detail-card">
                    <h3>Artikel paling banyak dibaca</h3>
                    @if ($smartInsightData['articles']['top']->isNotEmpty())
                        @php($maxArticleViews = max((int) $smartInsightData['articles']['top']->max('view_count'), 1))
                        <ul class="nextsid-smart-insight-bars">
                            @foreach ($smartInsightData['articles']['top'] as $article)
                                <li>
                                    <div>
                                        <span class="nextsid-smart-insight-bar-title">{{ $article->title }}</span>
                                        <strong>{{ number_format($article->view_count, 0, ',', '.') }}</strong>
                                    </div>
                                    <span class="nextsid-smart-insight-track"><i style="width: {{ $article->view_count / $maxArticleViews * 100 }}%"></i></span>
                                    <small>{{ $article->category?->name ?: 'Tanpa kategori' }} · kunjungan sepanjang waktu</small>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="nextsid-smart-insight-empty">Belum ada artikel publik.</p>
                    @endif
                </div>
                <div class="nextsid-smart-insight-detail-card">
                    <h3>Artikel per kategori</h3>
                    @if ($smartInsightData['articles']['categories']->isNotEmpty())
                        <ul class="nextsid-smart-insight-category-list">
                            @foreach ($smartInsightData['articles']['categories'] as $category)
                                <li><span>{{ $category->name }}</span><strong>{{ number_format($category->published_articles_count, 0, ',', '.') }}</strong></li>
                            @endforeach
                        </ul>
                    @else
                        <p class="nextsid-smart-insight-empty">Belum ada kategori aktif.</p>
                    @endif
                    <small class="nextsid-smart-insight-hint">Jumlah di samping nama kategori adalah artikel yang sudah terbit.</small>
                </div>
            </div>
        </section>

        <section class="nextsid-smart-insight-panel" id="smart-panel-village" role="tabpanel" aria-labelledby="smart-tab-village" tabindex="0" data-smart-insight-panel>
            <div class="nextsid-smart-insight-panel-heading"><h3>Ringkasan Informasi Desa</h3></div>
            @if (count($smartInsightData['village']['fields']))
                <dl class="nextsid-smart-insight-village-grid">
                    @foreach ($smartInsightData['village']['fields'] as $field)
                        <div><dt>{{ $field['label'] }}</dt><dd>{{ $field['value'] }}</dd></div>
                    @endforeach
                </dl>
            @else
                <p class="nextsid-smart-insight-empty">Informasi identitas desa belum diisi.</p>
            @endif
        </section>

        <section class="nextsid-smart-insight-panel" id="smart-panel-application" role="tabpanel" aria-labelledby="smart-tab-application" tabindex="0" data-smart-insight-panel>
            <div class="nextsid-smart-insight-panel-heading"><h3>Ringkasan Informasi Aplikasi</h3></div>
            <div class="nextsid-smart-insight-detail-grid nextsid-smart-insight-app-grid">
                <div class="nextsid-smart-insight-detail-card nextsid-smart-insight-app-card">
                    <span class="nextsid-smart-insight-app-mark" aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'building'])</span>
                    <span class="nextsid-smart-insight-card-label">Aplikasi</span>
                    <strong>{{ $smartInsightData['application']['name'] }}</strong>
                    <small>Versi {{ $smartInsightData['application']['version'] }}</small>
                </div>
                <div class="nextsid-smart-insight-detail-card">
                    <h3>Teknologi & tema</h3>
                    <ul class="nextsid-smart-insight-tech-list">
                        <li><span>Tema aktif</span><strong>{{ $smartInsightData['application']['theme'] }}</strong></li>
                        <li><span>Versi tema</span><strong>{{ $smartInsightData['application']['theme_version'] }}</strong></li>
                        <li><span>Framework</span><strong>Laravel</strong></li>
                        <li><span>Design system</span><strong>Tabler UI</strong></li>
                    </ul>
                </div>
            </div>
            <div class="nextsid-smart-insight-supports" aria-label="Fitur aplikasi">
                @foreach ($smartInsightData['application']['supports'] as $support)
                    <span>{{ str($support)->replace('-', ' ')->title() }}</span>
                @endforeach
                <span>Desain responsif</span>
            </div>
        </section>

        <section class="nextsid-smart-insight-panel" id="smart-panel-login" role="tabpanel" aria-labelledby="smart-tab-login" tabindex="0" data-smart-insight-panel>
            <div class="nextsid-smart-insight-panel-heading"><h3>Halaman Login</h3></div>
            <div class="nextsid-smart-insight-login-grid">
                <a class="nextsid-smart-insight-login-card" href="{{ $smartInsightData['login']['admin'] }}">
                    <span class="nextsid-smart-insight-app-mark" aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'building'])</span>
                    <span><strong>Login Admin</strong><small>Masuk ke dashboard pengelolaan desa.</small></span>
                    <span class="nextsid-smart-insight-login-arrow" aria-hidden="true">→</span>
                </a>
                @if ($smartInsightData['login']['resident_enabled'])
                    <a class="nextsid-smart-insight-login-card" href="{{ $smartInsightData['login']['resident'] }}">
                @else
                    <div class="nextsid-smart-insight-login-card is-disabled" aria-disabled="true">
                @endif
                    <span class="nextsid-smart-insight-app-mark" aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'users'])</span>
                    <span><strong>Login Layanan Mandiri</strong><small>{{ $smartInsightData['login']['resident_enabled'] ? 'Masuk ke layanan mandiri penduduk.' : 'Layanan Mandiri belum diaktifkan.' }}</small></span>
                    <span class="nextsid-smart-insight-login-arrow" aria-hidden="true">{{ $smartInsightData['login']['resident_enabled'] ? '→' : '—' }}</span>
                @if ($smartInsightData['login']['resident_enabled'])
                    </a>
                @else
                    </div>
                @endif
                @if ($smartInsightData['login']['attendance_enabled'])
                    <a class="nextsid-smart-insight-login-card" href="{{ $smartInsightData['login']['attendance'] }}">
                @else
                    <div class="nextsid-smart-insight-login-card is-disabled" aria-disabled="true">
                @endif
                    <span class="nextsid-smart-insight-app-mark" aria-hidden="true">@include('partials.public-service-icon', ['iconName' => 'clock'])</span>
                    <span><strong>Login Kehadiran Perangkat</strong><small>{{ $smartInsightData['login']['attendance_enabled'] ? 'Absensi perangkat desa dari jaringan terdaftar.' : 'Modul kehadiran belum diaktifkan.' }}</small></span>
                    <span class="nextsid-smart-insight-login-arrow" aria-hidden="true">{{ $smartInsightData['login']['attendance_enabled'] ? '→' : '—' }}</span>
                @if ($smartInsightData['login']['attendance_enabled'])
                    </a>
                @else
                    </div>
                @endif
            </div>
        </section>
    </div>
</section>

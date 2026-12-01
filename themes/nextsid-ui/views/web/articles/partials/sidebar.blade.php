@if ($popularArticles->isNotEmpty() || $articleSidebarWidgets !== [])
    <aside class="col-lg-4" aria-label="Artikel populer, kategori, dan arsip">
        <div class="d-grid gap-3">
            @if ($popularArticles->isNotEmpty())
                <section class="nextsid-widget-card card article-sidebar-popular" data-article-sidebar-tabs>
                    <div class="card-header article-sidebar-popular-header">
                        <h2 class="card-title">Postingan populer</h2>
                        <div class="article-sidebar-tabs" role="tablist" aria-label="Pilih daftar artikel">
                            <button class="article-sidebar-tab active" id="article-popular-tab" type="button" role="tab" aria-selected="true" aria-controls="article-popular-panel" tabindex="0" data-article-sidebar-tab>Populer</button>
                            <button class="article-sidebar-tab" id="article-random-tab" type="button" role="tab" aria-selected="false" aria-controls="article-random-panel" tabindex="-1" data-article-sidebar-tab>Random</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="article-sidebar-panel" id="article-popular-panel" role="tabpanel" aria-labelledby="article-popular-tab" data-article-sidebar-panel>
                            <div class="article-sidebar-post-list">
                                @foreach ($popularArticles as $popularArticle)
                                    <a class="article-sidebar-post" href="{{ $publicPath }}/artikel/{{ $popularArticle->slug }}">
                                        @if ($popularArticle->image_path)
                                            <img src="{{ app(\App\Services\PublicWebpImages::class)->url($popularArticle->image_path) }}" alt="" loading="lazy">
                                        @else
                                            <span class="article-sidebar-post-placeholder" aria-hidden="true">{{ mb_substr($popularArticle->title, 0, 1) }}</span>
                                        @endif
                                        <span class="article-sidebar-post-copy">
                                            <strong>{{ $popularArticle->title }}</strong>
                                            <small>{{ number_format($popularArticle->view_count, 0, ',', '.') }} dibaca · {{ $popularArticle->published_at->format('d-m-Y') }}</small>
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                        <div class="article-sidebar-panel" id="article-random-panel" role="tabpanel" aria-labelledby="article-random-tab" data-article-sidebar-panel hidden>
                            <div class="article-sidebar-post-list">
                                @foreach ($randomArticles as $randomArticle)
                                    <a class="article-sidebar-post" href="{{ $publicPath }}/artikel/{{ $randomArticle->slug }}">
                                        @if ($randomArticle->image_path)
                                            <img src="{{ app(\App\Services\PublicWebpImages::class)->url($randomArticle->image_path) }}" alt="" loading="lazy">
                                        @else
                                            <span class="article-sidebar-post-placeholder" aria-hidden="true">{{ mb_substr($randomArticle->title, 0, 1) }}</span>
                                        @endif
                                        <span class="article-sidebar-post-copy">
                                            <strong>{{ $randomArticle->title }}</strong>
                                            <small>{{ $randomArticle->category->name }} · {{ $randomArticle->published_at->format('d-m-Y') }}</small>
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </section>
            @endif
            @foreach ($articleSidebarWidgets as $articleSidebarWidget)
                @include('partials.public-widget', [
                    ...$articleSidebarWidget,
                    'widgetTitle' => $articleSidebarWidget['widget']->widget_key === 'menu_kategori'
                        ? 'Kategori & Topik'
                        : $articleSidebarWidget['widget']->title,
                ])
            @endforeach
        </div>
    </aside>
@endif

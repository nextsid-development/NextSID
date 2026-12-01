@extends('layouts.app')

@section('title', $selectedCategory ? $selectedCategory->name : 'Artikel')
@section('heading', $selectedCategory ? $selectedCategory->name : 'Artikel')
@section('description', $selectedCategory ? 'Artikel kategori '.$selectedCategory->name.' dari '.$village['name'].'.' : 'Berita, pengumuman, dan artikel resmi '.$village['name'].'.')

@section('content')
    <div class="row g-4">
        <div class="{{ $popularArticles->isNotEmpty() || $articleSidebarWidgets !== [] ? 'col-lg-8' : 'col-12' }}">
            <section class="nextsid-section article-index-page" aria-labelledby="article-index-heading">
                <div class="nextsid-section-head">
                    <div>
                        <span class="nextsid-section-kicker">Berita dan artikel</span>
                        <h1 id="article-index-heading">{{ $selectedCategory ? $selectedCategory->name : 'Artikel & Berita' }}</h1>
                    </div>
                    <form class="article-index-page-size" method="GET" action="{{ $publicPath }}/artikel">
                        @if ($selectedCategory)
                            <input type="hidden" name="kategori" value="{{ $selectedCategory->slug }}">
                        @endif
                        @php
                            $pageSizes = array_values(array_unique([$perPage, 10, 20, 100]));
                            sort($pageSizes);
                        @endphp
                        <label class="form-label mb-0" for="article-page-size">Tampilkan</label>
                        <select class="form-select form-select-sm" id="article-page-size" name="per_page">
                            @foreach ($pageSizes as $pageSize)
                                <option value="{{ $pageSize }}" @selected($perPage === $pageSize)>{{ $pageSize }} artikel</option>
                            @endforeach
                        </select>
                        <button class="btn btn-sm btn-outline-primary" type="submit">Terapkan</button>
                    </form>
                </div>

                @if ($articles->isNotEmpty())
                    <div class="nextsid-news-small-grid article-index-grid">
                        @foreach ($articles as $article)
                            <article class="nextsid-news-small-card">
                                <a class="nextsid-news-small-media" href="{{ $publicPath }}/artikel/{{ $article->slug }}" aria-label="Baca {{ $article->title }}">
                                    @if ($article->image_path)
                                        <img src="{{ app(\App\Services\PublicWebpImages::class)->url($article->image_path) }}" alt="{{ $article->title }}" loading="lazy">
                                    @else
                                        <span class="nextsid-news-thumbnail-placeholder" aria-hidden="true">{{ mb_substr($article->title, 0, 1) }}</span>
                                    @endif
                                </a>
                                <div class="nextsid-news-small-body">
                                    <small>{{ $article->category->name }} · {{ $article->published_at->format('d-m-Y') }}</small>
                                    <h3><a href="{{ $publicPath }}/artikel/{{ $article->slug }}">{{ $article->title }}</a></h3>
                                    @if ($article->excerpt)
                                        <p class="article-index-excerpt">{{ \Illuminate\Support\Str::limit($article->excerpt, 180) }}</p>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                    @if ($articles->hasPages())
                        <nav class="nextsid-news-pagination mt-4" aria-label="Navigasi halaman artikel">
                            {{ $articles->links('pagination::bootstrap-5') }}
                        </nav>
                    @endif
                @else
                    <p class="nextsid-empty-widget">Belum ada artikel yang dipublikasikan.</p>
                @endif
            </section>
        </div>

        @include('web.articles.partials.sidebar')
    </div>
@endsection

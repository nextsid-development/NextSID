@extends('layouts.app')

@section('title', 'Pencarian')
@section('heading', 'Pencarian')
@section('description', 'Cari berita, artikel, halaman, dan layanan '.$village['name'].'.')

@section('content')
    <section class="nextsid-search-page">
        <div class="page-header d-print-none">
            <div class="row align-items-center">
                <div class="col">
                    <h1 class="page-title">Cari informasi desa</h1>
                    <div class="text-secondary">Berita, halaman, dan fitur layanan dalam satu pencarian.</div>
                </div>
            </div>
        </div>
        <form class="card card-body mb-4" action="{{ $publicPath }}/cari" method="get" role="search">
            <label class="form-label" for="public-search-query">Kata kunci</label>
            <div class="input-group">
                <input class="form-control" id="public-search-query" type="search" name="q" value="{{ $query }}" maxlength="100" placeholder="Contoh: pelayanan, pembangunan, lapak" required>
                <button class="btn btn-primary" type="submit">Cari</button>
            </div>
        </form>

        @if ($query !== '')
            <p class="text-secondary mb-4">Hasil untuk <strong>{{ $query }}</strong></p>
            <div class="row g-4">
                @if ($articles->isNotEmpty())
                    <section class="col-12" aria-labelledby="search-articles-heading">
                        <h2 class="h3 mb-3" id="search-articles-heading">Berita dan artikel</h2>
                        <div class="row g-3">
                            @foreach ($articles as $article)
                                <article class="col-md-6">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <div class="text-secondary small mb-2">{{ $article->category->name }} · {{ $article->published_at->format('d-m-Y') }}</div>
                                            <h3 class="h4"><a href="{{ $publicPath }}/artikel/{{ $article->slug }}">{{ $article->title }}</a></h3>
                                            <p class="text-secondary mb-0">{{ $article->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($article->body), 180) }}</p>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($pages->isNotEmpty())
                    <section class="col-12" aria-labelledby="search-pages-heading">
                        <h2 class="h3 mb-3" id="search-pages-heading">Halaman</h2>
                        <div class="list-group">
                            @foreach ($pages as $page)
                                <a class="list-group-item list-group-item-action" href="{{ $page['url'] }}" @if ($page['external']) target="_blank" rel="noopener noreferrer" @endif>
                                    {{ $page['title'] }}
                                    @if ($page['external'])<span class="text-secondary small"> · Tautan eksternal</span>@endif
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($features->isNotEmpty())
                    <section class="col-12" aria-labelledby="search-features-heading">
                        <h2 class="h3 mb-3" id="search-features-heading">Fitur dan layanan</h2>
                        <div class="row g-3">
                            @foreach ($features as $feature)
                                <div class="col-sm-6 col-lg-4">
                                    <a class="card card-link h-100" href="{{ $feature['url'] }}">
                                        <div class="card-body">
                                            <h3 class="h4 mb-1">{{ $feature['title'] }}</h3>
                                            <p class="text-secondary mb-0">{{ $feature['subtitle'] }}</p>
                                        </div>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($articles->isEmpty() && $pages->isEmpty() && $features->isEmpty())
                    <div class="col-12">
                        <div class="empty">
                            <p class="empty-title">Belum ada hasil</p>
                            <p class="empty-subtitle text-secondary">Coba kata kunci lain atau periksa ejaannya.</p>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </section>
@endsection

@extends('layouts.app')

@php
    $articleDescription = \Illuminate\Support\Str::squish(strip_tags((string) ($article->excerpt ?: $article->body)));
    if (mb_strlen($articleDescription, 'UTF-8') > 150) {
        $articleDescription = mb_substr($articleDescription, 0, 149, 'UTF-8').'…';
    }
    $articleAuthor = $article->author?->name ?: 'Redaksi Desa';
@endphp

@section('title', $article->title)
@section('heading', $article->title)
@section('description', $articleDescription)
@section('og_type', 'article')
@section('og_image', $article->image_path ? url(app(\App\Services\PublicWebpImages::class)->url($article->image_path)) : asset('icons/icon-512x512.webp'))
@section('og_image_alt', 'Foto berita: '.$article->title)

@section('content')
    <div class="row g-4">
        <div class="{{ $popularArticles->isNotEmpty() || $articleSidebarWidgets !== [] ? 'col-lg-8' : 'col-12' }}">
    <nav class="article-breadcrumb" aria-label="Breadcrumb">
        <ol>
            <li><a href="{{ request()->attributes->get('village_home_path') ?: '/' }}">Beranda</a></li>
            <li><a href="{{ $publicPath }}/artikel">Artikel</a></li>
            <li aria-current="page"><span>{{ $article->category->name }}</span></li>
        </ol>
    </nav>
    <header class="article-page-header">
        <h1 class="article-page-title">{{ $article->title }}</h1>
        <p class="article-page-description">{{ $articleDescription }}</p>
        <div class="article-byline">
            <span class="article-author-avatar" aria-hidden="true">{{ mb_substr($articleAuthor, 0, 1) }}</span>
            <span class="article-byline-copy">
                <strong>{{ $articleAuthor }}</strong>
                <time datetime="{{ $article->published_at->toAtomString() }}">{{ $article->published_at->format('d-m-Y H:i') }}</time>
            </span>
        </div>
    </header>
    <article class="card">
        @if ($article->image_path)
            <img class="card-img-top object-fit-cover" src="{{ app(\App\Services\PublicWebpImages::class)->url($article->image_path) }}" alt="{{ $article->title }}">
        @endif
        <div class="card-body">
            <div class="text-secondary mb-3">
                <a href="{{ $publicPath }}/artikel?kategori={{ urlencode($article->category->slug) }}">{{ $article->category->name }}</a>
                · {{ $article->published_at->format('d-m-Y H:i') }}
            </div>
            <div class="article-body">{!! $article->body !!}</div>
            @php
                $articleUrl = url()->current();
                $articleShareText = $article->title.' '.$articleUrl;
                $articleShareImage = $article->image_path
                    ? url(app(\App\Services\PublicWebpImages::class)->url($article->image_path))
                    : asset('icons/icon-512x512.webp');
                $siteHost = request()->getHost();
            @endphp
            <div class="pFoot">
                @if ($previousArticle || $nextArticle)
                    <nav class="pFoot-navigation" aria-label="Navigasi artikel">
                        @if ($previousArticle)
                            <a class="pFoot-navigation-link" href="{{ $publicPath }}/artikel/{{ $previousArticle->slug }}">
                                <span>Artikel lebih lama</span>
                                <strong>{{ $previousArticle->title }}</strong>
                            </a>
                        @else
                            <span class="pFoot-navigation-empty"></span>
                        @endif
                        @if ($nextArticle)
                            <a class="pFoot-navigation-link pFoot-navigation-next" href="{{ $publicPath }}/artikel/{{ $nextArticle->slug }}">
                                <span>Artikel lebih baru</span>
                                <strong>{{ $nextArticle->title }}</strong>
                            </a>
                        @endif
                    </nav>
                @endif

                <section class="pFoot-source" aria-label="Ikuti sumber berita">
                    <div>
                        <strong>Ikuti informasi dari situs desa</strong>
                        <p>Tambahkan situs ini sebagai sumber pilihan di Google.</p>
                    </div>
                    <a class="btn btn-primary" href="https://www.google.com/preferences/source?q={{ urlencode($siteHost) }}" target="_blank" rel="noopener noreferrer">
                        <svg class="pFoot-google-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" aria-hidden="true">
                            <path fill="#4285F4" d="M43.6 24.5c0-1.4-.1-2.7-.4-4H24v7.5h11c-.5 2.4-1.9 4.5-4 5.9v4.9h6.5c3.8-3.5 6.1-8.6 6.1-14.3z"/>
                            <path fill="#34A853" d="M24 44c5.4 0 9.9-1.8 13.2-5.2l-6.5-4.9c-1.8 1.2-4 2-6.7 2-5.2 0-9.6-3.5-11.2-8.2H6.1v5.1C9.4 39.5 16.2 44 24 44z"/>
                            <path fill="#FBBC05" d="M12.8 27.7c-.4-1.2-.7-2.4-.7-3.7s.2-2.5.7-3.7v-5.1H6.1C4.7 18 4 20.9 4 24s.7 6 2.1 8.8l6.7-5.1z"/>
                            <path fill="#EA4335" d="M24 12.4c2.9 0 5.5 1 7.5 3l5.6-5.6C33.9 6.4 29.4 4 24 4 16.2 4 9.4 8.5 6.1 15.2l6.7 5.1c1.6-4.7 6-7.9 11.2-7.9z"/>
                        </svg>
                        Ikuti di Google
                    </a>
                </section>

                <section aria-labelledby="article-share-heading" data-article-share>
                    <h2 class="pFoot-heading" id="article-share-heading">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="18" cy="5" r="3"/>
                            <circle cx="6" cy="12" r="3"/>
                            <circle cx="18" cy="19" r="3"/>
                            <path d="m8.7 10.7 6.6-4.4M8.7 13.3l6.6 4.4"/>
                        </svg>
                        Bagikan artikel
                    </h2>
                    <div class="pFoot-share-list">
                        <a class="pFoot-share-button pFoot-share-facebook" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($articleUrl) }}" target="_blank" rel="noopener noreferrer">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M13.5 21v-8h2.7l.4-3.1h-3.1v-2c0-.9.3-1.5 1.6-1.5h1.7V3.6c-.3 0-1.3-.1-2.4-.1-2.4 0-4.1 1.5-4.1 4.2v2.3H7.6v3.1h2.7v8z"/></svg>
                            Facebook
                        </a>
                        <a class="pFoot-share-button pFoot-share-whatsapp" href="https://api.whatsapp.com/send?text={{ urlencode($articleShareText) }}" target="_blank" rel="noopener noreferrer">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a9.7 9.7 0 0 0-8.3 14.8L2.5 22l5.4-1.2A9.7 9.7 0 1 0 12 2zm0 17.6a7.8 7.8 0 0 1-4-1.1l-.3-.2-3.2.7.7-3.1-.2-.3A7.8 7.8 0 1 1 12 19.6zm4.3-5.8c-.2-.1-1.4-.7-1.6-.8s-.4-.1-.5.1-.6.8-.8 1-.3.2-.5.1a6.4 6.4 0 0 1-1.9-1.2 7.1 7.1 0 0 1-1.3-1.6c-.1-.2 0-.3.1-.4l.4-.5.2-.4v-.4c-.1-.1-.5-1.3-.7-1.8-.2-.5-.4-.4-.5-.4h-.4c-.2 0-.4.1-.6.3s-.8.8-.8 1.9.8 2.2.9 2.4a9.2 9.2 0 0 0 3.5 3.2c.5.2.9.4 1.2.5.5.2 1 .2 1.3.1.4-.1 1.4-.6 1.6-1.1s.2-1 .2-1.1-.1-.2-.3-.3z"/></svg>
                            WhatsApp
                        </a>
                        <a class="pFoot-share-button pFoot-share-telegram" href="https://t.me/share/url?url={{ urlencode($articleUrl) }}&amp;text={{ urlencode($article->title) }}" target="_blank" rel="noopener noreferrer">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="m21.8 4.2-3.3 15.6c-.2 1.1-.8 1.4-1.7.9l-4.7-3.5-2.3 2.2c-.3.3-.5.5-1 .5l.3-4.8 8.7-7.9c.4-.3-.1-.5-.6-.2L6.5 13.9 1.9 12.5c-1-.3-1-1 .2-1.5L20 4c.8-.3 1.5.2 1.8.2z"/></svg>
                            Telegram
                        </a>
                        <a class="pFoot-share-button pFoot-share-x" href="https://twitter.com/intent/tweet?url={{ urlencode($articleUrl) }}&amp;text={{ urlencode($article->title) }}" target="_blank" rel="noopener noreferrer">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M18.9 2h3.3l-7.2 8.3L23.5 22h-6.6l-5.2-6.8L5.8 22H2.5l7.7-8.9L2 2h6.8l4.7 6.2L18.9 2zm-1.2 18h1.8L7.9 3.9H6z"/></svg>
                            X
                        </a>
                        <button class="pFoot-share-button pFoot-share-copy" type="button" data-copy-article-link="{{ $articleUrl }}" aria-label="Salin tautan artikel">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M8 3h10a2 2 0 0 1 2 2v12h-2V5H8z"/><path fill="currentColor" d="M5 7h10a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2zm0 2v10h10V9z"/></svg>
                            Salin link
                        </button>
                        <button class="pFoot-share-button pFoot-share-more" type="button" data-article-share-open aria-haspopup="dialog" aria-controls="article-share-modal" aria-expanded="false">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true"><circle fill="currentColor" cx="5" cy="12" r="2"/><circle fill="currentColor" cx="12" cy="12" r="2"/><circle fill="currentColor" cx="19" cy="12" r="2"/></svg>
                            More
                        </button>
                    </div>
                    <p class="pFoot-share-status" data-article-share-status role="status" aria-live="polite"></p>

                    <div class="nextsid-superapp-modal article-share-modal" id="article-share-modal" data-article-share-modal hidden role="dialog" aria-modal="true" aria-labelledby="article-share-modal-title" aria-describedby="article-share-modal-status">
                        <div class="nextsid-superapp-modal-backdrop" data-article-share-close></div>
                        <section class="nextsid-superapp-modal-panel article-share-modal-panel">
                            <div class="nextsid-superapp-modal-head">
                                <h2 id="article-share-modal-title">Bagikan artikel</h2>
                                <button type="button" data-article-share-close aria-label="Tutup">×</button>
                            </div>
                            <div class="article-share-modal-grid">
                                <a class="article-share-modal-item pFoot-share-linkedin" href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($articleUrl) }}" target="_blank" rel="noopener noreferrer">
                                    <span class="article-share-modal-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M5.2 8.2a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM3.5 9.5h3.4V20H3.5zM9 9.5h3.3v1.4h.1a3.6 3.6 0 0 1 3.2-1.7c3.4 0 4 2.2 4 5V20h-3.5v-5.2c0-1.2 0-2.8-1.8-2.8s-2 1.3-2 2.7V20H9z"/></svg></span>
                                    <span><strong>LinkedIn</strong><small>Bagikan artikel</small></span>
                                </a>
                                <a class="article-share-modal-item pFoot-share-pinterest" href="https://www.pinterest.com/pin/create/button/?url={{ urlencode($articleUrl) }}&amp;media={{ urlencode($articleShareImage) }}&amp;description={{ urlencode($article->title) }}" target="_blank" rel="noopener noreferrer">
                                    <span class="article-share-modal-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-3.6 19.3c0-.8 0-1.9.2-2.8l1.3-5.3s-.3-.6-.3-1.5c0-1.4.8-2.4 1.8-2.4.8 0 1.2.6 1.2 1.4 0 .8-.5 2-.8 3.1-.2 1 .5 1.8 1.5 1.8 1.8 0 3-2.3 3-5.1 0-2.1-1.4-3.7-4-3.7-2.9 0-4.8 2.2-4.8 4.7 0 .9.3 1.5.7 2 .2.2.2.3.1.6l-.2.8c-.1.3-.3.4-.6.3-1.2-.5-1.8-1.9-1.8-3.4 0-2.5 2.1-5.5 6.4-5.5 3.4 0 5.7 2.5 5.7 5.2 0 3.6-2 6.3-5 6.3-1 0-2-.6-2.3-1.2l-.6 2.4c-.2.9-.7 1.8-1 2.4A10 10 0 1 0 12 2z"/></svg></span>
                                    <span><strong>Pinterest</strong><small>Bagikan gambar</small></span>
                                </a>
                                <a class="article-share-modal-item pFoot-share-reddit" href="https://www.reddit.com/submit?url={{ urlencode($articleUrl) }}&amp;title={{ urlencode($article->title) }}" target="_blank" rel="noopener noreferrer">
                                    <span class="article-share-modal-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zm5.1 10.1a1.2 1.2 0 0 1 .1.5c0 2-2.3 3.6-5.2 3.6s-5.2-1.6-5.2-3.6a1.2 1.2 0 0 1 .1-.5 1.6 1.6 0 1 1 2.1-2.4 8.4 8.4 0 0 1 3-.5 8.4 8.4 0 0 1 3 .5 1.6 1.6 0 1 1 2.1 2.4zm-7.4 1.5c.5.5 1.3.8 2.3.8s1.8-.3 2.3-.8a.5.5 0 0 0-.7-.7c-.4.4-.9.5-1.6.5s-1.2-.2-1.6-.5a.5.5 0 0 0-.7.7zm.2-2.1a.8.8 0 1 0 0-1.6.8.8 0 0 0 0 1.6zm4.2 0a.8.8 0 1 0 0-1.6.8.8 0 0 0 0 1.6z"/></svg></span>
                                    <span><strong>Reddit</strong><small>Bagikan diskusi</small></span>
                                </a>
                                <a class="article-share-modal-item pFoot-share-email" href="mailto:?subject={{ urlencode($article->title) }}&amp;body={{ urlencode($articleShareText) }}">
                                    <span class="article-share-modal-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M3 5h18a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2zm9 7L3 7v10h18V7zm0-1.8L19.5 7h-15z"/></svg></span>
                                    <span><strong>Email</strong><small>Kirim lewat email</small></span>
                                </a>
                                <button class="article-share-modal-item pFoot-share-copy" type="button" data-copy-article-link="{{ $articleUrl }}">
                                    <span class="article-share-modal-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M8 3h10a2 2 0 0 1 2 2v12h-2V5H8z"/><path fill="currentColor" d="M5 7h10a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2zm0 2v10h10V9z"/></svg></span>
                                    <span><strong>Salin link</strong><small>Salin tautan artikel</small></span>
                                </button>
                            </div>
                            <p class="pFoot-share-status" id="article-share-modal-status" data-article-share-status role="status" aria-live="polite"></p>
                        </section>
                    </div>
                </section>

                @if ($relatedArticles->isNotEmpty())
                    <section aria-labelledby="related-articles-heading">
                        <h2 class="pFoot-heading" id="related-articles-heading">Artikel terkait</h2>
                        <div class="pFoot-related-grid">
                            @foreach ($relatedArticles as $relatedArticle)
                                <a class="pFoot-related-card" href="{{ $publicPath }}/artikel/{{ $relatedArticle->slug }}">
                                    @if ($relatedArticle->image_path)
                                        <img src="{{ app(\App\Services\PublicWebpImages::class)->url($relatedArticle->image_path) }}" alt="" loading="lazy">
                                    @else
                                        <span class="pFoot-related-placeholder" aria-hidden="true">{{ mb_substr($relatedArticle->title, 0, 1) }}</span>
                                    @endif
                                    <span class="pFoot-related-copy">
                                        <small>{{ $relatedArticle->category->name }} · {{ $relatedArticle->published_at->format('d-m-Y') }}</small>
                                        <strong>{{ $relatedArticle->title }}</strong>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        </div>
        <div class="card-footer"><a href="{{ $publicPath }}/artikel">Kembali ke daftar artikel</a></div>
    </article>

    @if ($article->comments_enabled)
        <section class="card mt-4" id="komentar" aria-labelledby="comments-heading">
            <div class="card-header">
                <h2 class="card-title" id="comments-heading">Komentar</h2>
            </div>
            <div class="card-body">
                @if (session('comment_status'))
                    <div class="alert alert-success" role="status">{{ session('comment_status') }}</div>
                @endif
                @forelse ($comments as $comment)
                    <article class="border-bottom pb-3 mb-3">
                        <div class="fw-semibold">{{ $comment->author_name }}</div>
                        <div class="text-secondary small">{{ $comment->created_at->format('d-m-Y H:i') }}</div>
                        <p class="mb-2" style="white-space: pre-wrap">{{ $comment->body }}</p>
                        @foreach ($comment->children as $reply)
                            <div class="border-start ps-3 ms-3 mt-3">
                                <div class="fw-semibold">{{ $reply->author_name }} <span class="badge bg-blue-lt">Admin</span></div>
                                <div class="text-secondary small">{{ $reply->created_at->format('d-m-Y H:i') }}</div>
                                <p class="mb-0" style="white-space: pre-wrap">{{ $reply->body }}</p>
                            </div>
                        @endforeach
                    </article>
                @empty
                    <p class="text-secondary">Belum ada komentar yang ditampilkan.</p>
                @endforelse
            </div>
            <div class="card-body border-top">
                <h3 class="h3">Kirim komentar</h3>
                <p class="text-secondary">Komentar akan ditampilkan setelah ditinjau admin desa.</p>
                <form method="POST" action="{{ $publicPath }}/artikel/{{ $article->slug }}/komentar">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="author_name">Nama</label>
                        <input class="form-control @error('author_name') is-invalid @enderror" id="author_name" name="author_name" value="{{ old('author_name') }}" maxlength="80" required>
                        @error('author_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="author_email">Email (opsional)</label>
                        <input class="form-control @error('author_email') is-invalid @enderror" id="author_email" name="author_email" type="email" value="{{ old('author_email') }}" maxlength="254">
                        @error('author_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="author_phone">No. HP (opsional)</label>
                        <input class="form-control @error('author_phone') is-invalid @enderror" id="author_phone" name="author_phone" value="{{ old('author_phone') }}" maxlength="32">
                        @error('author_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="comment_body">Komentar</label>
                        <textarea class="form-control @error('body') is-invalid @enderror" id="comment_body" name="body" rows="4" maxlength="5000" required>{{ old('body') }}</textarea>
                        @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @include('partials.captcha-challenge', ['captcha' => $captcha])
                    <button class="btn btn-primary" type="submit">Kirim komentar</button>
                </form>
            </div>
        </section>
    @endif
        </div>

        @include('web.articles.partials.sidebar')
    </div>
@endsection

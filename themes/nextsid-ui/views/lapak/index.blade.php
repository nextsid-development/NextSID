@extends('layouts.app')

@section('title', 'Lapak Warga')
@section('heading', 'Produk Desa')
@section('description', 'Temukan produk warga '.$village['name'].', lihat keterangannya, lalu hubungi penjual atau buka rute menuju lokasi yang dipublikasikan.')

@section('content')
    <section class="nextsid-section nextsid-market-page">
        <div class="nextsid-section-head">
            <div>
                <span class="nextsid-section-kicker">Produk unggulan warga</span>
                <h1>Lapak Warga</h1>
                <p class="text-secondary mb-0">Jelajahi produk warga dan hubungi pelapak secara langsung.</p>
            </div>
        </div>

        <form class="nextsid-market-filters" method="GET" action="{{ $publicPath }}/lapak">
            <label class="visually-hidden" for="lapak-search">Cari produk</label>
            <input class="form-control" id="lapak-search" name="q" value="{{ $search }}" placeholder="Cari produk atau keterangan">
            <label class="visually-hidden" for="lapak-category">Kategori produk</label>
            <select class="form-select" id="lapak-category" name="kategori">
                <option value="">Semua kategori</option>
                @foreach ($categories as $option)
                    <option value="{{ $option }}" @selected($category === $option)>{{ $option }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary" type="submit">Cari produk</button>
        </form>

        @if ($products->isNotEmpty())
            <div class="nextsid-market-page-grid">
                @foreach ($products as $product)
                    @php($metadata = is_array($product->metadata) ? $product->metadata : [])
                    <article class="nextsid-market-page-card">
                        <a class="nextsid-market-page-image" href="{{ $publicPath }}/lapak/{{ $product->id }}" aria-label="Lihat detail {{ $product->title }}">
                            @if (! empty($metadata['image_path']))
                                <img src="{{ app(\App\Services\PublicWebpImages::class)->url($metadata['image_path']) }}" alt="{{ $product->title }}" loading="lazy">
                            @else
                                <span class="nextsid-market-placeholder" aria-hidden="true">L</span>
                            @endif
                        </a>
                        <div class="nextsid-market-page-body">
                            @if (! empty($metadata['category']))<span class="badge bg-blue-lt">{{ $metadata['category'] }}</span>@endif
                            <h2><a href="{{ $publicPath }}/lapak/{{ $product->id }}">{{ $product->title }}</a></h2>
                            @if (is_numeric($metadata['price'] ?? null))
                                <strong class="nextsid-market-page-price">Rp {{ number_format((float) $metadata['price'], 0, ',', '.') }}<small> / {{ $metadata['unit'] ?? 'produk' }}</small></strong>
                            @endif
                            @if ($product->resident && filter_var($metadata['publish_seller_name'] ?? false, FILTER_VALIDATE_BOOLEAN))
                                <small class="text-secondary">Pelapak: {{ $product->resident->name }}</small>
                            @endif
                            <p>{{ \Illuminate\Support\Str::limit(strip_tags((string) $product->description), 110) }}</p>
                            <div class="nextsid-market-page-actions">
                                <a class="btn btn-sm btn-outline-primary" href="{{ $publicPath }}/lapak/{{ $product->id }}">Detail</a>
                                @if ($product->whatsappUrl())
                                    <a class="btn btn-sm btn-success" href="{{ $product->whatsappUrl() }}" target="_blank" rel="noopener noreferrer">Chat</a>
                                @endif
                                @if ($product->mapUrl($village['name']))
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ $product->mapUrl($village['name']) }}" target="_blank" rel="noopener noreferrer">Peta</a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            @if ($products->hasPages())
                <div class="nextsid-news-pagination mt-4">{{ $products->links() }}</div>
            @endif
        @else
            <p class="nextsid-empty-widget">Belum ada produk yang cocok dengan pencarian ini.</p>
        @endif
    </section>
@endsection

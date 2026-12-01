@extends('layouts.app')

@php
    $metadata = is_array($product->metadata) ? $product->metadata : [];
    $publicSellerName = $product->resident && filter_var($metadata['publish_seller_name'] ?? false, FILTER_VALIDATE_BOOLEAN)
        ? $product->resident->name
        : null;
@endphp

@section('title', $product->title)
@section('heading', 'Detail produk')
@section('description', \Illuminate\Support\Str::limit(strip_tags((string) ($product->description ?: $product->title)), 155))

@section('content')
    <article class="nextsid-market-product-detail">
        <a class="btn btn-sm btn-outline-secondary mb-3" href="{{ $publicPath }}/lapak">← Kembali ke Lapak Warga</a>
        <div class="nextsid-market-product-layout">
            <div class="nextsid-market-product-image">
                @if (! empty($metadata['image_path']))
                    <img src="{{ app(\App\Services\PublicWebpImages::class)->url($metadata['image_path']) }}" alt="{{ $product->title }}">
                @else
                    <div class="nextsid-market-placeholder" aria-hidden="true">L</div>
                @endif
            </div>
            <section class="nextsid-market-product-content">
                @if (! empty($metadata['category']))<span class="badge bg-blue-lt mb-2">{{ $metadata['category'] }}</span>@endif
                <h1>{{ $product->title }}</h1>
                @if (is_numeric($metadata['price'] ?? null))
                    <strong class="nextsid-market-product-price">Rp {{ number_format((float) $metadata['price'], 0, ',', '.') }}<small> / {{ $metadata['unit'] ?? 'produk' }}</small></strong>
                @endif
                @if ($publicSellerName)
                    <p class="nextsid-market-seller">Pelapak: <strong>{{ $publicSellerName }}</strong></p>
                @endif
                @if ($product->description)
                    <div class="nextsid-market-product-description">{!! nl2br(e($product->description)) !!}</div>
                @endif
                @if (! empty($metadata['location']) && filter_var($metadata['map_public'] ?? false, FILTER_VALIDATE_BOOLEAN))
                    <p class="text-secondary mb-3">Area: {{ $metadata['location'] }}</p>
                @endif
                <div class="nextsid-market-product-actions">
                    @if ($product->whatsappUrl())
                        <a class="btn btn-success" href="{{ $product->whatsappUrl() }}" target="_blank" rel="noopener noreferrer">Chat WhatsApp pelapak</a>
                    @endif
                    @if ($product->mapUrl($village['name']))
                        <a class="btn btn-outline-primary" href="{{ $product->mapUrl($village['name']) }}" target="_blank" rel="noopener noreferrer">Lihat lokasi di peta</a>
                    @endif
                </div>
            </section>
        </div>
    </article>
@endsection

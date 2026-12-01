@extends('layouts.app')

@section('title', $album->title)
@section('heading', $album->title)
@section('description', $album->description ?: 'Album '.$album->title.' milik '.$village['name'].'.')

@section('content')
    <div class="mb-3">
        <a class="btn btn-outline-secondary btn-sm" href="{{ rtrim((string) request()->attributes->get('village_home_path'), '/') }}/galeri">Kembali ke galeri</a>
    </div>
    @if ($album->description)
        <p class="text-secondary">{{ $album->description }}</p>
    @endif
    @if ($images->isEmpty())
        <section class="card"><div class="card-body text-secondary">Album ini belum memiliki foto publik.</div></section>
    @else
        <div class="row row-cards">
            @foreach ($images as $image)
                <div class="col-sm-6 col-lg-4">
                    <figure class="card">
                        <img class="card-img-top object-fit-cover" src="{{ $image->image_path ? app(\App\Services\PublicWebpImages::class)->url($image->image_path) : $image->image_url }}" alt="{{ $image->title }}" loading="lazy">
                        <figcaption class="card-body">
                            <h2 class="card-title">{{ $image->title }}</h2>
                            @if ($image->caption)
                                <p class="text-secondary mb-0">{{ $image->caption }}</p>
                            @endif
                        </figcaption>
                    </figure>
                </div>
            @endforeach
        </div>
        {{ $images->links() }}
    @endif
@endsection

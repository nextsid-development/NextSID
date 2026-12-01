@extends('layouts.app')

@section('title', 'Galeri')
@section('heading', 'Galeri desa')
@section('description', 'Album kegiatan, dokumentasi, dan galeri foto resmi '.$village['name'].'.')

@section('content')
    <section class="card">
        <div class="card-header"><h2 class="card-title">Album kegiatan dan informasi desa</h2></div>
        <div class="card-body">
            @if ($albums->isEmpty())
                <p class="text-secondary mb-0">Belum ada album publik.</p>
            @else
                <div class="row row-cards">
                    @foreach ($albums as $album)
                        <div class="col-sm-6 col-lg-4">
                            <a class="card card-link" href="{{ rtrim((string) request()->attributes->get('village_home_path'), '/') }}/galeri/{{ $album->slug }}">
                                @if ($album->coverImage)
                                    <img class="card-img-top object-fit-cover" src="{{ $album->coverImage->image_path ? app(\App\Services\PublicWebpImages::class)->url($album->coverImage->image_path) : $album->coverImage->image_url }}" alt="{{ $album->coverImage->title }}" height="220" loading="lazy">
                                @endif
                                <div class="card-body">
                                    <h3 class="card-title">{{ $album->title }}</h3>
                                    @if ($album->description)
                                        <p class="text-secondary">{{ $album->description }}</p>
                                    @endif
                                    <span class="text-secondary small">{{ $album->active_images_count }} foto</span>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
                {{ $albums->links() }}
            @endif
        </div>
    </section>
@endsection

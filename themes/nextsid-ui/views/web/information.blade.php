@extends('layouts.app')

@section('title', $page['title'])
@section('description', $page['description'])

@section('content')
    <header class="page-header d-print-none">
        <div class="row align-items-center">
            <div class="col">
                <h1 class="page-title">{{ $page['title'] }}</h1>
                <div class="text-secondary">{{ $page['description'] }}</div>
            </div>
        </div>
    </header>

    <section class="card" aria-labelledby="public-information-title">
        <div class="card-body">
            <h2 class="card-title" id="public-information-title">{{ $page['title'] }}</h2>
            <p class="mb-0">{{ $page['notice'] }}</p>

            @if ($page['show_contact'] ?? false)
                @if ($phone !== '' || $email !== '')
                    <h3 class="h4 mt-4">Kontak Publik Desa</h3>
                    <ul class="list-unstyled mb-0">
                        @if ($phone !== '')
                            <li><a href="tel:{{ $phoneUrl }}">{{ $phone }}</a></li>
                        @endif
                        @if ($email !== '')
                            <li><a href="mailto:{{ $email }}">{{ $email }}</a></li>
                        @endif
                    </ul>
                @else
                    <p class="text-secondary mt-4 mb-0">Kontak publik desa belum dicantumkan.</p>
                @endif
            @endif
        </div>
        <div class="card-footer">
            <a class="btn btn-outline-primary" href="{{ request()->attributes->get('village_home_path') ?: '/' }}">Kembali ke beranda</a>
        </div>
    </section>
@endsection

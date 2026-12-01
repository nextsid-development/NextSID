@extends('layouts.app')

@section('title', 'Pembangunan Desa')
@section('heading', 'Pembangunan Desa')
@section('description', 'Informasi kegiatan pembangunan, lokasi, anggaran, volume, dan dokumentasi desa '.$village['name'].'.')

@section('content')
    <section class="nextsid-section nextsid-development-page">
        <div class="nextsid-section-head">
            <div>
                <span class="nextsid-section-kicker">Pembangunan dan kemajuan desa</span>
                <h1>Pembangunan Desa</h1>
                <p class="text-secondary mb-0">Informasi kegiatan pembangunan, anggaran, lokasi, volume, dan dokumentasi progres.</p>
            </div>
        </div>

        @if ($projects->isNotEmpty())
            <div class="nextsid-development-page-grid">
                @foreach ($projects as $project)
                    @php
                        $metadata = is_array($project->metadata) ? $project->metadata : [];
                        $photo = $metadata['foto'] ?? data_get($metadata, 'dokumentasi.0.gambar');
                        $sources = $metadata['sumber_dana'] ?? [];
                        $sources = is_array($sources) ? $sources : [$sources];
                    @endphp
                    <article class="nextsid-development-card">
                        @if ($photo)
                            <img class="nextsid-development-image" src="{{ app(\App\Services\PublicWebpImages::class)->url($photo) }}" alt="Dokumentasi {{ $project->title }}" loading="lazy" decoding="async">
                        @else
                            <div class="nextsid-development-image nextsid-development-placeholder" aria-hidden="true">
                                @include('partials.public-service-icon', ['iconName' => 'construction'])
                            </div>
                        @endif
                        <div class="nextsid-development-card-body">
                            <div class="nextsid-development-card-meta">
                                <span>{{ $metadata['tahun_anggaran'] ?? $project->record_date?->format('Y') }}</span>
                                @if (! empty($metadata['sifat_proyek']))<span>{{ $metadata['sifat_proyek'] === 'LANJUTAN' ? 'Lanjutan' : 'Baru' }}</span>@endif
                            </div>
                            <h2>{{ $project->title }}</h2>
                            @if (! empty($metadata['lokasi']))<p class="nextsid-development-location">{{ $metadata['lokasi'] }}</p>@endif
                            @if ($project->description)<p class="nextsid-development-description">{{ $project->description }}</p>@endif
                            <dl class="nextsid-development-details">
                                @if (! empty($metadata['volume']))
                                    <div><dt>Volume</dt><dd>{{ $metadata['volume'] }}</dd></div>
                                @endif
                                @if ((int) ($metadata['anggaran'] ?? 0) > 0)
                                    <div><dt>Anggaran</dt><dd>Rp {{ number_format((int) $metadata['anggaran'], 0, ',', '.') }}</dd></div>
                                @endif
                                @if (! empty($metadata['pelaksana_kegiatan']))
                                    <div><dt>Pelaksana</dt><dd>{{ $metadata['pelaksana_kegiatan'] }}</dd></div>
                                @endif
                                @if (count($sources))
                                    <div><dt>Sumber dana</dt><dd>{{ implode(', ', $sources) }}</dd></div>
                                @endif
                            </dl>
                            @if (! empty($metadata['dokumentasi']))
                                <div class="nextsid-development-documentation" aria-label="Dokumentasi progres">
                                    @foreach ($metadata['dokumentasi'] as $item)
                                        @if (! empty($item['gambar']))
                                            <figure>
                                                <img src="{{ app(\App\Services\PublicWebpImages::class)->url($item['gambar']) }}" alt="{{ $item['keterangan'] ?? 'Dokumentasi '.$project->title }}" loading="lazy" decoding="async">
                                                <figcaption>
                                                    @if (isset($item['persentase']))<strong>{{ $item['persentase'] }}%</strong>@endif
                                                    {{ $item['keterangan'] ?? '' }}
                                                </figcaption>
                                            </figure>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            @if ($projects->hasPages())
                <div class="nextsid-news-pagination mt-4">{{ $projects->links() }}</div>
            @endif
        @else
            <p class="nextsid-empty-widget">Data pembangunan belum tersedia.</p>
        @endif
    </section>
@endsection

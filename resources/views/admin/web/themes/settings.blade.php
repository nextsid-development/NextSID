@extends('layouts.admin')

@section('title', 'Pengaturan tema')
@section('heading', 'Pengaturan tema')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">{{ $theme->name }}</h2>
                <div class="text-secondary">Pengaturan disimpan pada database desa dan tidak diekspor lintas tenant. Tema NextSID UI juga mengatur banner hari perayaan pada halaman depan.</div>
            </div>
            <div class="card-actions">
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/admin-web/tema">Kembali</a>
            </div>
        </div>
        <form method="POST" action="{{ $adminPath }}/admin-web/tema/{{ $theme->id }}/pengaturan" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="card-body">
                @if ($options === [])
                    <div class="alert alert-info mb-0">Pengaturan khusus untuk tema ini belum tersedia.</div>
                @else
                    <div class="row g-3">
                        @foreach ($options as $option)
                            @php
                                $key = is_array($option) ? ($option['key'] ?? '') : (string) $option;
                                $label = is_array($option) ? ($option['label'] ?? $key) : $key;
                                $type = is_array($option) ? ($option['type'] ?? 'text') : 'text';
                                $value = is_array($option) ? ($option['value'] ?? '') : '';
                                $fieldValue = old('options.'.$key, $theme->options[$key] ?? $value);
                            @endphp
                            @if ($key !== '')
                                <div class="col-md-6">
                                    @if ($type === 'checkbox')
                                        <div class="form-check form-switch mt-md-4">
                                            <input type="hidden" name="options[{{ $key }}]" value="0">
                                            <input class="form-check-input" id="theme-option-{{ $key }}" name="options[{{ $key }}]" type="checkbox" value="1" @checked((bool) $fieldValue)>
                                            <label class="form-check-label" for="theme-option-{{ $key }}">{{ $label }}</label>
                                        </div>
                                    @elseif ($type === 'file')
                                        <label class="form-label" for="theme-option-{{ $key }}">{{ $label }}</label>
                                        <input class="form-control" id="theme-option-{{ $key }}" name="options[{{ $key }}]" type="file" accept="image/jpeg,image/png,image/webp">
                                        @if ($key === 'event_banner_image' && ! empty($theme->options['event_banner_image_path']))
                                            <div class="mt-2">
                                                <img class="img-thumbnail" src="{{ app(\App\Services\PublicWebpImages::class)->url($theme->options['event_banner_image_path']) }}" alt="Gambar banner hari perayaan saat ini" style="max-height: 160px">
                                                <div class="form-hint">Gambar saat ini. Pilih berkas baru untuk menggantinya.</div>
                                            </div>
                                        @endif
                                        <div class="form-hint">Opsional. Format JPG, PNG, atau WebP, maksimal 5 MB. Disarankan resolusi 1920 × 600 piksel. Agar teks atau logo tidak terpotong di layar ponsel, tempatkan elemen penting di area tengah gambar.</div>
                                    @elseif ($type === 'textarea')
                                        <label class="form-label" for="theme-option-{{ $key }}">{{ $label }}</label>
                                        <textarea class="form-control" id="theme-option-{{ $key }}" name="options[{{ $key }}]" maxlength="500">{{ $fieldValue }}</textarea>
                                    @else
                                        <label class="form-label" for="theme-option-{{ $key }}">{{ $label }}</label>
                                        <input class="form-control" id="theme-option-{{ $key }}" name="options[{{ $key }}]" type="{{ in_array($type, ['text', 'color'], true) ? $type : 'text' }}" maxlength="500" value="{{ $fieldValue }}">
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
            @if ($options !== [])
                <div class="card-footer d-flex justify-content-end gap-2">
                    <a class="btn btn-outline-secondary" href="{{ $adminPath }}/admin-web/tema">Batal</a>
                    <button class="btn btn-primary" type="submit">Simpan pengaturan</button>
                </div>
            @endif
        </form>
    </section>
@endsection

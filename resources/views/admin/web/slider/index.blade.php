@extends('layouts.admin')

@section('title', 'Slider')
@section('heading', 'Slider')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">Periksa kembali sumber slider dan album yang dipilih.</div>
    @endif

    <section class="card">
        <div class="card-header"><h2 class="card-title">Pengaturan slider utama</h2></div>
        <form method="POST" action="{{ $adminPath }}/admin-web/slider">
            @csrf
            @method('PUT')
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label required" for="source">Sumber gambar</label>
                        <select class="form-select @error('source') is-invalid @enderror" id="source" name="source" required>
                            <option value="latest" @selected(old('source', $setting->source) === 'latest')>Artikel terbaru</option>
                            <option value="featured" @selected(old('source', $setting->source) === 'featured')>Artikel pilihan</option>
                            <option value="gallery" @selected(old('source', $setting->source) === 'gallery')>Album galeri</option>
                        </select>
                        @error('source')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6" id="album-field">
                        <label class="form-label" for="album_id">Album sumber</label>
                        <select class="form-select @error('album_id') is-invalid @enderror" id="album_id" name="album_id">
                            <option value="">Pilih album aktif dengan foto aktif</option>
                            @foreach ($albums as $album)
                                <option value="{{ $album->id }}" @selected((string) old('album_id', $setting->album_id) === (string) $album->id)>{{ $album->title }}</option>
                            @endforeach
                        </select>
                        @error('album_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if ($albums->isEmpty())
                            <div class="form-hint">Aktifkan album dan setidaknya satu foto sebelum menggunakan sumber galeri.</div>
                        @endif
                    </div>
                    <div class="col-md-4">
                        <label class="form-label required" for="image_count">Jumlah gambar</label>
                        <input class="form-control @error('image_count') is-invalid @enderror" id="image_count" name="image_count" type="number" min="1" max="20" value="{{ old('image_count', $setting->image_count) }}" required>
                        @error('image_count')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-hint">Paling banyak 20 gambar ditampilkan.</div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button class="btn btn-primary" type="submit">Simpan pengaturan</button>
            </div>
        </form>
    </section>

    <script>
        const sliderSource = document.getElementById('source');
        const sliderAlbumField = document.getElementById('album-field');
        const sliderAlbum = document.getElementById('album_id');
        const updateSliderSource = () => {
            const useGallery = sliderSource.value === 'gallery';
            sliderAlbumField.hidden = !useGallery;
            sliderAlbum.required = useGallery;
        };
        sliderSource.addEventListener('change', updateSliderSource);
        updateSliderSource();
    </script>
@endsection

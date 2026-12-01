@extends('layouts.admin')

@section('title', $format->exists ? 'Atur format surat' : 'Tambah format surat')
@section('heading', $format->exists ? 'Atur format surat' : 'Tambah format surat')

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <form class="card" method="POST" enctype="multipart/form-data" action="{{ $format->exists ? $adminPath.'/pengaturan-surat/'.$format->id : $adminPath.'/pengaturan-surat' }}">
        @csrf
        @if ($format->exists)@method('PUT')@endif
        <div class="card-body">
            <div class="alert alert-warning" role="note">Format contoh yang disediakan bukan pengesahan hukum. Sesuaikan isi, kop, kode klasifikasi, penomoran, pejabat penandatangan, dan logo dengan peraturan daerah desa. Jangan gunakan lambang Garuda sebelum aset resminya diverifikasi.</div>
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label required" for="format-name">Nama format</label>
                    <input class="form-control" id="format-name" name="name" value="{{ old('name', $format->name) }}" maxlength="160" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="format-slug">Slug</label>
                    <input class="form-control" id="format-slug" name="slug" value="{{ old('slug', $format->slug) }}" maxlength="180">
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="format-kind">Kelompok format</label>
                    <select class="form-select" id="format-kind" name="kind" required>
                        <option value="standard" @selected(old('kind', $format->kind ?: 'standard') === 'standard')>Surat keterangan</option>
                        <option value="dinas" @selected(old('kind', $format->kind) === 'dinas')>Surat Dinas</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="format-code">Kode klasifikasi / kode surat</label>
                    <input class="form-control" id="format-code" name="code" value="{{ old('code', $format->code) }}" maxlength="40">
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="format-order">Urutan</label>
                    <input class="form-control" id="format-order" name="sort_order" type="number" min="0" max="65535" value="{{ old('sort_order', $format->sort_order ?? 0) }}" required>
                </div>
                <div class="col-12">
                    <label class="form-label required" for="number-format">Pola nomor otomatis</label>
                    <input class="form-control" id="number-format" name="number_format" value="{{ old('number_format', $format->number_format ?: '[kode_surat]/[nomor,3]/[kode_desa]/[bulan_romawi]/[tahun]') }}" maxlength="100" required>
                    <div class="form-hint">Token yang tersedia: [kode_surat], [nomor,3], [kode_desa], [bulan_romawi], [tahun]. [nomor] wajib ada; lebar angka 1–10. Pola dan kode dapat berbeda menurut aturan daerah.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="logo-source">Logo kop surat</label>
                    <select class="form-select" id="logo-source" name="logo_source" data-letter-logo-source required>
                        <option value="village" @selected(old('logo_source', $format->logo_source ?: 'village') === 'village')>Logo identitas desa/kabupaten</option>
                        <option value="garuda" @selected(old('logo_source', $format->logo_source) === 'garuda')>Lambang Garuda</option>
                    </select>
                </div>
                <div class="col-md-8" data-letter-garuda-upload @if (old('logo_source', $format->logo_source) !== 'garuda') hidden @endif>
                    <label class="form-label" for="garuda-logo">Aset lambang Garuda resmi</label>
                    <input class="form-control" id="garuda-logo" name="garuda_logo" type="file" accept=".png,.jpg,.jpeg,image/png,image/jpeg">
                    <div class="form-hint">PNG/JPG maksimal 2 MB. Unggah hanya aset resmi yang telah diverifikasi.</div>
                    @if ($format->garuda_logo_path)
                        <img class="mt-2" src="{{ asset('storage/'.$format->garuda_logo_path) }}" alt="Pratinjau lambang Garuda" style="max-width:100px;max-height:100px">
                    @endif
                </div>
                <div class="col-12">
                    <label class="form-label" for="form-fields">Kolom isian tambahan</label>
                    <textarea class="form-control font-monospace" id="form-fields" name="form_fields" rows="5" maxlength="10000" aria-describedby="form-fields-hint">{{ old('form_fields', $formFields) }}</textarea>
                    <div class="form-hint" id="form-fields-hint">Satu kolom per baris: kunci|Label|text atau textarea atau date atau number|required atau optional. Contoh: tujuan_surat|Tujuan surat|text|required. Kunci dipakai sebagai &#123;&#123;kunci&#125;&#125; di template.</div>
                </div>
                <div class="col-12">
                    <label class="form-label required" for="format-template">Isi template HTML</label>
                    <textarea class="form-control font-monospace" id="format-template" name="template" rows="16" maxlength="400000" required>{{ old('template', $format->template) }}</textarea>
                    <div class="form-hint">Token tersedia: &#123;&#123;nomor_surat&#125;&#125;, &#123;&#123;tanggal_surat&#125;&#125;, &#123;&#123;kode_surat&#125;&#125;, &#123;&#123;jenis_surat&#125;&#125;, &#123;&#123;nama_desa&#125;&#125;, &#123;&#123;jabatan_penandatangan&#125;&#125;, &#123;&#123;nama_penandatangan&#125;&#125;, &#123;&#123;nip_penandatangan&#125;&#125;, &#123;&#123;nama&#125;&#125;, &#123;&#123;nik&#125;&#125;, &#123;&#123;alamat&#125;&#125;, &#123;&#123;keperluan&#125;&#125;, serta kolom tambahan di atas. HTML berbahaya akan dibuang.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="format-status">Status</label>
                    <select class="form-select" id="format-status" name="is_active" required>
                        <option value="1" @selected((string) old('is_active', $format->is_active ?? true) === '1')>Aktif</option>
                        <option value="0" @selected((string) old('is_active', $format->is_active ?? true) === '0')>Nonaktif</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between">
            <a class="btn btn-outline-secondary" href="{{ $adminPath }}/pengaturan-surat">Kembali</a>
            <button class="btn btn-primary" type="submit">Simpan format</button>
        </div>
    </form>
    <script>
        document.querySelector('[data-letter-logo-source]')?.addEventListener('change', (event) => {
            const upload = document.querySelector('[data-letter-garuda-upload]');
            if (upload) upload.hidden = event.target.value !== 'garuda';
        });
    </script>
@endsection

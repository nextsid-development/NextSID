@extends('layouts.app')

@section('title', 'Dokumen Pribadi Layanan Mandiri')

@section('content')
    <div class="row justify-content-center py-4">
        <div class="col-lg-10">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <div class="page-pretitle">Layanan warga · {{ $village['name'] }}</div>
                    <h1 class="mb-0">Dokumen Pribadi</h1>
                </div>
                <a class="btn btn-outline-secondary" href="{{ $servicePath }}/beranda">Beranda Layanan</a>
            </div>

            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif

            <section class="card mb-4">
                <div class="card-header"><h2 class="card-title">Tambah dokumen</h2></div>
                <form method="POST" action="{{ $servicePath }}/dokumen" enctype="multipart/form-data">
                    @csrf
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required" for="document-type">Jenis dokumen</label>
                                <input class="form-control" id="document-type" name="document_type" value="{{ old('document_type') }}" maxlength="100" placeholder="Contoh: Kartu Keluarga" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required" for="document-name">Nama/keterangan</label>
                                <input class="form-control" id="document-name" name="name" value="{{ old('name') }}" maxlength="160" placeholder="Contoh: KK terbaru" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label required" for="document-file">Berkas</label>
                                <input class="form-control" id="document-file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                                <div class="form-hint">PDF, JPG, atau PNG. Maksimal 5 MB. Berkas hanya dapat diakses oleh pemilik akun.</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer text-end"><button class="btn btn-primary" type="submit">Simpan Dokumen</button></div>
                </form>
            </section>

            <section class="card">
                <div class="card-header"><h2 class="card-title">Dokumen tersimpan</h2></div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead><tr><th>Jenis dokumen</th><th>Nama</th><th>Berkas</th><th>Diunggah</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                            @forelse ($documents as $document)
                                <tr>
                                    <td>{{ $document->document_type }}</td>
                                    <td>{{ $document->name }}</td>
                                    <td>{{ $document->original_name }}</td>
                                    <td>{{ $document->created_at->format('d-m-Y H:i') }}</td>
                                    <td class="text-end">
                                        <div class="btn-list justify-content-end">
                                            <a class="btn btn-sm btn-outline-primary" href="{{ $servicePath }}/dokumen/{{ $document->id }}/unduh">Unduh</a>
                                            <form method="POST" action="{{ $servicePath }}/dokumen/{{ $document->id }}" onsubmit="return confirm('Hapus dokumen ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-secondary py-5">Belum ada dokumen pribadi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($documents->hasPages())
                    <div class="card-footer">{{ $documents->links() }}</div>
                @endif
            </section>
        </div>
    </div>
@endsection

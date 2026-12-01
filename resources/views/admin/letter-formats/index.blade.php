@extends('layouts.admin')

@section('title', 'Format surat')
@section('heading', 'Format surat')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="text-secondary mb-0">Format, penomoran, kop, dan kolom surat diatur per desa. Periksa kesesuaiannya dengan peraturan daerah sebelum digunakan.</p>
        <a class="btn btn-primary" href="{{ $adminPath }}/pengaturan-surat/create">Tambah format</a>
    </div>
    <section class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Nama format</th><th>Jenis</th><th>Penomoran</th><th>Logo</th><th>Digunakan</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($formats as $format)
                        <tr>
                            <td><strong>{{ $format->name }}</strong><div class="text-secondary small">{{ $format->code ?: 'Tanpa kode klasifikasi' }}</div></td>
                            <td>{{ $format->kind === 'dinas' ? 'Surat Dinas' : 'Surat keterangan' }}</td>
                            <td><code>{{ $format->number_format }}</code></td>
                            <td>{{ $format->logo_source === 'garuda' ? 'Garuda' : 'Logo identitas desa' }}</td>
                            <td>{{ $format->service_types_count }} layanan · {{ $format->letters_count }} surat</td>
                            <td><span class="badge {{ $format->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $format->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/pengaturan-surat/{{ $format->id }}/edit">Atur</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-5">Belum ada format surat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($formats->hasPages())<div class="card-footer">{{ $formats->links() }}</div>@endif
    </section>
@endsection

@extends('layouts.admin')

@section('title', 'Jenis Layanan Surat')
@section('heading', 'Jenis Layanan Surat')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <div class="d-flex justify-content-end mb-3">
        <a class="btn btn-primary" href="{{ $adminPath }}/jenis-layanan-surat/create">Tambah jenis layanan</a>
    </div>
    <section class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Jenis layanan</th><th>Persyaratan</th><th>Permohonan</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($types as $type)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $type->name }}</div>
                                @if ($type->description)<div class="text-secondary small">{{ $type->description }}</div>@endif
                            </td>
                            <td>{{ count($type->required_documents) }}</td>
                            <td>{{ $type->requests_count }}</td>
                            <td><span class="badge {{ $type->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $type->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="text-end">
                                <div class="btn-list justify-content-end">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/jenis-layanan-surat/{{ $type->id }}/edit">Ubah</a>
                                    @if ($type->requests_count === 0)
                                        <form method="POST" action="{{ $adminPath }}/jenis-layanan-surat/{{ $type->id }}" onsubmit="return confirm('Hapus jenis layanan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-5">Belum ada jenis layanan surat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($types->hasPages())<div class="card-footer">{{ $types->links() }}</div>@endif
    </section>
@endsection

@extends('layouts.admin')

@section('title', $typeLabel)
@section('heading', $typeLabel)

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap mb-3">
        <p class="text-secondary mb-0">Kelola data {{ strtolower($typeLabel) }} dengan menggambar geometri pada peta.</p>
        <a class="btn btn-primary" href="{{ $adminPath }}/pemetaan/{{ $type }}/create">Tambah {{ strtolower($typeLabel) }}</a>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>Nama</th><th>Deskripsi</th><th class="w-1">Tindakan</th></tr></thead>
                <tbody>
                    @forelse ($features as $feature)
                        <tr>
                            <td class="fw-medium">{{ $feature->name }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($feature->description, 120) }}</td>
                            <td>
                                <div class="btn-list flex-nowrap">
                                    <a class="btn btn-outline-primary btn-sm" href="{{ $adminPath }}/pemetaan/{{ $type }}/{{ $feature->id }}/edit">Ubah</a>
                                    <form method="POST" action="{{ $adminPath }}/pemetaan/{{ $type }}/{{ $feature->id }}" onsubmit="return confirm('Hapus data peta ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="text-secondary text-center py-4" colspan="3">Belum ada data {{ strtolower($typeLabel) }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($features->hasPages())
            <div class="card-footer">{{ $features->links() }}</div>
        @endif
    </div>
@endsection

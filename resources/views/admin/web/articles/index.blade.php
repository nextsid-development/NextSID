@extends('layouts.admin')

@section('title', 'Artikel')
@section('heading', 'Artikel')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Artikel website</h2>
            <div class="card-actions"><a class="btn btn-primary" href="{{ $adminPath }}/admin-web/artikel/create">Tulis artikel</a></div>
        </div>
        <div class="card-body border-bottom">
            <form method="GET" action="{{ $adminPath }}/admin-web/artikel" class="row g-2">
                <div class="col-md">
                    <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Cari judul atau ringkasan" aria-label="Cari artikel">
                </div>
                <div class="col-md-auto">
                    <select class="form-select" name="status" aria-label="Filter status artikel">
                        <option value="">Semua status</option>
                        <option value="draft" @selected($status === 'draft')>Draf</option>
                        <option value="published" @selected($status === 'published')>Terbit</option>
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Terapkan</button></div>
                @if ($search !== '' || $status !== null)
                    <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ $adminPath }}/admin-web/artikel">Reset</a></div>
                @endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr><th>Judul</th><th>Kategori</th><th>Status</th><th>Jadwal terbit</th><th>Dilihat</th><th><span class="visually-hidden">Aksi</span></th></tr>
                </thead>
                <tbody>
                    @forelse ($articles as $article)
                        <tr>
                            <td>
                                <div class="fw-medium">{{ $article->title }}</div>
                                <div class="small text-secondary">{{ $article->author?->name ?? 'Admin' }} · Diperbarui {{ $article->updated_at->format('d-m-Y H:i') }}</div>
                            </td>
                            <td>{{ $article->category->name }}</td>
                            <td>
                                @if ($article->status === 'published' && $article->published_at?->isFuture())
                                    <span class="badge bg-yellow-lt">Terjadwal</span>
                                @else
                                    <span class="badge {{ $article->status === 'published' ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $article->status === 'published' ? 'Terbit' : 'Draf' }}</span>
                                @endif
                            </td>
                            <td>{{ $article->published_at?->format('d-m-Y H:i') ?? '—' }}</td>
                            <td>{{ number_format($article->view_count, 0, ',', '.') }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    @if ($article->status === 'published' && $article->published_at?->isPast())
                                        <a class="btn btn-sm btn-outline-secondary" href="{{ $publicPath }}/artikel/{{ $article->slug }}" target="_blank" rel="noopener">Lihat</a>
                                    @endif
                                    <a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/admin-web/artikel/{{ $article->id }}/edit">Ubah</a>
                                    <form method="POST" action="{{ $adminPath }}/admin-web/artikel/{{ $article->id }}" onsubmit="return confirm('Hapus artikel ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-5">Belum ada artikel.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($articles->hasPages())
            <div class="card-footer">{{ $articles->links() }}</div>
        @endif
    </section>
@endsection

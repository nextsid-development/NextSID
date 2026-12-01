@extends('layouts.admin')

@section('title', 'Komentar')
@section('heading', 'Komentar')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <section class="card">
        <div class="card-header"><h2 class="card-title">Moderasi komentar artikel</h2></div>
        <div class="card-body border-bottom">
            <form method="GET" action="{{ $adminPath }}/admin-web/komentar" class="row g-2">
                <div class="col-md-4">
                    <label class="form-label" for="status">Status komentar</label>
                    <select class="form-select" id="status" name="status">
                        <option value="" @selected($status === '')>Semua status</option>
                        <option value="pending" @selected($status === 'pending')>Menunggu moderasi</option>
                        <option value="approved" @selected($status === 'approved')>Aktif</option>
                        <option value="hidden" @selected($status === 'hidden')>Tidak aktif</option>
                    </select>
                </div>
                <div class="col-auto align-self-end"><button class="btn btn-outline-primary" type="submit">Terapkan</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Pengirim</th><th>Komentar</th><th>Artikel</th><th>Status</th><th>Waktu</th><th class="w-1">Tindakan</th></tr></thead>
                <tbody>
                    @forelse ($comments as $comment)
                        <tr>
                            <td>
                                <div class="fw-medium">{{ $comment->author_name }}</div>
                                @if ($comment->author_email)<div class="small text-secondary">{{ $comment->author_email }}</div>@endif
                                @if ($comment->author_phone)<div class="small text-secondary">{{ $comment->author_phone }}</div>@endif
                            </td>
                            <td class="text-wrap">{{ \Illuminate\Support\Str::limit($comment->body, 180) }}</td>
                            <td>{{ $comment->article->title }}</td>
                            <td>
                                @if ($comment->status === 'pending')
                                    <span class="badge bg-yellow-lt">Menunggu moderasi</span>
                                @elseif ($comment->status === 'approved')
                                    <span class="badge bg-green-lt">Aktif</span>
                                @else
                                    <span class="badge bg-secondary-lt">Tidak aktif</span>
                                @endif
                            </td>
                            <td>{{ $comment->created_at->format('d-m-Y H:i') }}</td>
                            <td>
                                <div class="btn-list flex-nowrap">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/admin-web/komentar/{{ $comment->id }}">Detail</a>
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ $adminPath }}/admin-web/komentar/{{ $comment->id }}/edit">Ubah</a>
                                    <form method="POST" action="{{ $adminPath }}/admin-web/komentar/{{ $comment->id }}/status">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $comment->status === 'approved' ? 'hidden' : 'approved' }}">
                                        <button class="btn btn-sm {{ $comment->status === 'approved' ? 'btn-outline-warning' : 'btn-success' }}" type="submit">
                                            {{ $comment->status === 'approved' ? 'Nonaktifkan' : 'Setujui' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ $adminPath }}/admin-web/komentar/{{ $comment->id }}" onsubmit="return confirm('Hapus komentar dan semua balasannya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="text-secondary text-center" colspan="6">Belum ada komentar pada status ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($comments->hasPages())
            <div class="card-footer">{{ $comments->links() }}</div>
        @endif
    </section>
@endsection

@extends('layouts.admin')

@section('title', 'Widget')
@section('heading', 'Widget')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->has('widget_ids'))
        <div class="alert alert-danger" role="alert">{{ $errors->first('widget_ids') }}</div>
    @endif
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Widget portal publik</h2>
            <div class="card-actions"><a class="btn btn-primary" href="{{ $adminPath }}/admin-web/widget/create">Tambah widget khusus</a></div>
        </div>
        <div class="card-body border-bottom">
            <form method="GET" action="{{ $adminPath }}/admin-web/widget" class="row g-2">
                <div class="col-md-4">
                    <label class="form-label visually-hidden" for="status">Filter status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="" @selected($status === '')>Semua status</option>
                        <option value="1" @selected($status === '1')>Aktif</option>
                        <option value="0" @selected($status === '0')>Nonaktif</option>
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Terapkan</button></div>
            </form>
            @if ($status === '')
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                    <p class="small text-secondary mb-0">Seret widget atau gunakan tombol naik/turun, lalu simpan urutannya.</p>
                    <button class="btn btn-primary" type="submit" form="widget-order-form" data-widget-order-save disabled>Simpan urutan</button>
                </div>
                <div class="small text-secondary mt-2" data-widget-order-status aria-live="polite"></div>
                <form id="widget-order-form" method="POST" action="{{ $adminPath }}/admin-web/widget/order" data-widget-order-form>
                    @csrf
                    @method('PATCH')
                </form>
            @else
                <p class="small text-secondary mb-0 mt-3">Pilih “Semua status” untuk mengubah urutan seluruh widget.</p>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr>@if ($status === '')<th class="w-1">Pindah</th>@endif<th>Nama widget</th><th>Jenis</th><th>Urutan</th><th>Status</th><th class="w-1">Pengelolaan</th></tr></thead>
                <tbody @if ($status === '') data-widget-sort-list @endif>
                    @foreach ($widgets as $widget)
                        <tr @if ($status === '') data-widget-row="{{ $widget->id }}" @endif>
                            @if ($status === '')
                                <td>
                                    <div class="btn-group btn-group-sm" role="group" aria-label="Pindahkan {{ $widget->title }}">
                                        <button class="btn btn-outline-secondary" type="button" draggable="true" data-widget-drag-handle aria-label="Seret {{ $widget->title }}" title="Seret untuk memindahkan">↕</button>
                                        <button class="btn btn-outline-secondary" type="button" data-widget-move="up" aria-label="Naikkan {{ $widget->title }}" title="Naikkan">↑</button>
                                        <button class="btn btn-outline-secondary" type="button" data-widget-move="down" aria-label="Turunkan {{ $widget->title }}" title="Turunkan">↓</button>
                                    </div>
                                </td>
                            @endif
                            <td>
                                <div class="fw-medium">{{ $widget->title }}</div>
                                @if ($widget->widget_type === 'custom' && $widget->content)
                                    <div class="small text-secondary">{{ \Illuminate\Support\Str::limit($widget->content, 120) }}</div>
                                @endif
                            </td>
                            <td>{{ $widget->widget_type === 'system' ? 'Sistem' : 'Khusus' }}</td>
                            <td>
                                <form class="d-flex gap-2" method="POST" action="{{ $adminPath }}/admin-web/widget/{{ $widget->id }}/order">
                                    @csrf
                                    @method('PATCH')
                                    <input class="form-control form-control-sm" type="number" name="sort_order" min="0" max="1000000" value="{{ $widget->sort_order }}" aria-label="Urutan {{ $widget->title }}">
                                    <button class="btn btn-sm btn-outline-secondary" type="submit">Atur</button>
                                </form>
                            </td>
                            <td>
                                @if ($widget->supportsPublicRendering())
                                    <form method="POST" action="{{ $adminPath }}/admin-web/widget/{{ $widget->id }}/status">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_active" value="{{ $widget->is_active ? '0' : '1' }}">
                                        <button class="btn btn-sm {{ $widget->is_active ? 'btn-success' : 'btn-outline-secondary' }}" type="submit">
                                            {{ $widget->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="badge bg-secondary-lt">Segera</span>
                                @endif
                            </td>
                            <td>
                                <div class="btn-list flex-nowrap">
                                    @if ($widget->widget_type === 'custom')
                                        <a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/admin-web/widget/{{ $widget->id }}/edit">Ubah</a>
                                        <form method="POST" action="{{ $adminPath }}/admin-web/widget/{{ $widget->id }}" onsubmit="return confirm('Hapus widget khusus ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                        </form>
                                    @elseif ($widget->widget_key === 'aparatur_desa')
                                        <a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/admin-web/widget/{{ $widget->id }}/settings">Pengaturan</a>
                                    @else
                                        <span class="text-secondary small">Widget sistem</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection

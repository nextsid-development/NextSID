@extends('layouts.admin')

@section('title', 'Modul')
@section('heading', 'Modul')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->has('module'))
        <div class="alert alert-danger" role="alert">{{ $errors->first('module') }}</div>
    @endif

    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Status modul NextSID</h2>
                <div class="text-secondary">Aktifkan hanya modul yang sudah tersedia. Modul pihak ketiga dapat didaftarkan setelah kontrak integrasi aman tersedia.</div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr>
                        <th>Modul</th>
                        <th>Kelompok</th>
                        <th>Ketersediaan</th>
                        <th>Status desa</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($modules as $module)
                        <tr>
                            <td class="fw-medium">{{ $module->name }}</td>
                            <td>{{ $module->group_name }}</td>
                            <td>
                                @if ($module->is_available)
                                    <span class="badge bg-green-lt">Tersedia</span>
                                @else
                                    <span class="badge bg-secondary-lt">Segera</span>
                                @endif
                            </td>
                            <td>
                                @if ($module->is_enabled)
                                    <span class="badge bg-blue-lt">Aktif</span>
                                @else
                                    <span class="badge bg-secondary-lt">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($module->is_available)
                                    <form class="d-inline" method="POST" action="{{ $adminPath }}/modul/{{ $module->key }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_enabled" value="{{ $module->is_enabled ? '0' : '1' }}">
                                        <button class="btn btn-sm {{ $module->is_enabled ? 'btn-outline-danger' : 'btn-outline-primary' }}" type="submit">
                                            {{ $module->is_enabled ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @else
                                    <button class="btn btn-sm btn-outline-secondary" type="button" disabled>Belum tersedia</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection

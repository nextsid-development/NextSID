@extends('layouts.admin')

@section('title', 'Statistik kependudukan')
@section('heading', 'Statistik kependudukan')

@section('content')
    <div class="row row-cards mb-3">
        <div class="col-md-4"><section class="card"><div class="card-body"><div class="text-secondary">Penduduk aktif</div><div class="h1 mb-0">{{ number_format($activeResidents) }}</div></div></section></div>
        <div class="col-md-4"><section class="card"><div class="card-body"><div class="text-secondary">Keluarga</div><div class="h1 mb-0">{{ number_format($families) }}</div></div></section></div>
        <div class="col-md-4"><section class="card"><div class="card-body"><div class="text-secondary">Dusun</div><div class="h1 mb-0">{{ number_format($dusun->count()) }}</div></div></section></div>
    </div>

    <div class="row row-cards">
        <section class="card col-md-6">
            <div class="card-header"><h2 class="card-title">Jenis kelamin</h2></div>
            <div class="table-responsive"><table class="table card-table"><tbody>@foreach ($genderGroups as [$label, $count])<tr><td>{{ $label }}</td><td class="text-end fw-medium">{{ number_format($count) }}</td></tr>@endforeach</tbody></table></div>
        </section>
        <section class="card col-md-6">
            <div class="card-header"><h2 class="card-title">Kelompok umur</h2></div>
            <div class="table-responsive"><table class="table card-table"><tbody>@foreach ($ageGroups as [$label, $count])<tr><td>{{ $label }} tahun</td><td class="text-end fw-medium">{{ number_format($count) }}</td></tr>@endforeach</tbody></table></div>
        </section>
        <section class="card col-12">
            <div class="card-header"><h2 class="card-title">Penduduk aktif per dusun</h2></div>
            <div class="table-responsive"><table class="table card-table"><thead><tr><th>Dusun</th><th class="text-end">Jumlah</th></tr></thead><tbody>@foreach ($dusun as $region)<tr><td>{{ $region->name }}</td><td class="text-end fw-medium">{{ number_format($region->residents_count) }}</td></tr>@endforeach</tbody></table></div>
        </section>
    </div>
@endsection

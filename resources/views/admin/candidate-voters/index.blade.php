@extends('layouts.admin')

@section('title', 'Calon pemilih')
@section('heading', 'Calon pemilih')

@section('content')
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar calon pemilih</h2>
            <div class="card-actions no-print">
                <button class="btn btn-outline-secondary" type="button" onclick="window.print()">Cetak halaman</button>
            </div>
        </div>
        <div class="card-body">
            <p class="text-secondary">
                Daftar dihitung untuk tanggal pemilihan berdasarkan data OpenSID: penduduk aktif WNI, berusia minimal 17 tahun pada tanggal tersebut atau memiliki kode status kawin 2–4, dan tidak memiliki kode pekerjaan 6 atau 7. Data kewarganegaraan, perkawinan, dan pekerjaan yang tidak tersedia tidak dimasukkan.
            </p>
            <form method="GET" action="{{ $adminPath }}/calon-pemilih" class="row g-2 mb-4 no-print">
                <div class="col-md-3">
                    <label class="form-label" for="election-date">Tanggal pemilihan</label>
                    <input class="form-control" id="election-date" type="date" name="election_date" value="{{ $electionDate->format('Y-m-d') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="candidate-gender">Jenis kelamin</label>
                    <select class="form-select" id="candidate-gender" name="gender">
                        <option value="">Semua</option>
                        <option value="L" @selected($gender === 'L')>Laki-laki</option>
                        <option value="P" @selected($gender === 'P')>Perempuan</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="candidate-search">Pencarian</label>
                    <input class="form-control" id="candidate-search" type="search" name="search" value="{{ $search }}" maxlength="100" placeholder="Nama, NIK, atau nomor KK">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary w-100" type="submit">Terapkan</button>
                </div>
            </form>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <strong>Untuk tanggal {{ $electionDate->format('d-m-Y') }}</strong>
                <span class="text-secondary">{{ $candidates->total() }} calon pemilih</span>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>NIK</th>
                            <th>Nomor KK</th>
                            <th>Jenis kelamin</th>
                            <th>Alamat</th>
                            <th>Dusun / RW / RT</th>
                            <th>Umur pada tanggal pemilihan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($candidates as $resident)
                            @php
                                $rt = $resident->family?->region;
                                $rw = $rt?->parent;
                                $dusun = $rw?->parent;
                            @endphp
                            <tr>
                                <td>{{ $resident->name }}</td>
                                <td>{{ $resident->nik }}</td>
                                <td>{{ $resident->family?->kk_number ?? $resident->kk_number ?? '—' }}</td>
                                <td>{{ $resident->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                                <td>{{ $resident->family?->address ?: ($resident->address ?: '—') }}</td>
                                <td>{{ collect([$resident->dusun ?: $dusun?->name, $resident->rw ?: $rw?->name, $resident->rt ?: $rt?->name])->filter()->join(' / ') ?: '—' }}</td>
                                <td>{{ $resident->birth_date?->diffInYears($electionDate) ?? 'Tidak diketahui' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-secondary py-5">Tidak ada calon pemilih yang sesuai dengan tanggal dan filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($candidates->hasPages())
            <div class="card-footer d-flex align-items-center no-print">
                <p class="m-0 text-secondary">Menampilkan {{ $candidates->firstItem() }}–{{ $candidates->lastItem() }} dari {{ $candidates->total() }} data</p>
                <div class="ms-auto">{{ $candidates->links() }}</div>
            </div>
        @endif
    </section>
@endsection

@push('styles')
    <style>
        @media print {
            .no-print, .navbar, footer { display: none !important; }
        }
    </style>
@endpush

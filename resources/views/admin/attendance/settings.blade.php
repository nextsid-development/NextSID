@extends('layouts.admin')

@section('title', 'Pengaturan kehadiran')
@section('heading', 'Pengaturan kehadiran')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <div class="row g-3">
        <div class="col-12">
            <form class="card" method="POST" action="{{ $adminPath }}/jam-kerja">
                @csrf
                @method('PUT')
                <div class="card-header">
                    <h2 class="card-title">Jadwal kerja mingguan</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead>
                            <tr><th>Hari</th><th>Status</th><th>Jam masuk</th><th>Jam pulang</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($weekdays as $weekday => $label)
                                @php($schedule = $schedules->get($weekday))
                                <tr>
                                    <td class="fw-semibold">{{ $label }}</td>
                                    <td>
                                        <input type="hidden" name="schedules[{{ $weekday }}][is_workday]" value="0">
                                        <label class="form-check">
                                            <input class="form-check-input" type="checkbox" name="schedules[{{ $weekday }}][is_workday]" value="1" @checked((bool) old("schedules.{$weekday}.is_workday", $schedule?->is_workday ?? false))>
                                            <span class="form-check-label">Hari kerja</span>
                                        </label>
                                    </td>
                                    <td><input class="form-control" type="time" name="schedules[{{ $weekday }}][start_time]" value="{{ old("schedules.{$weekday}.start_time", $schedule?->start_time ? substr($schedule->start_time, 0, 5) : '') }}"></td>
                                    <td><input class="form-control" type="time" name="schedules[{{ $weekday }}][end_time]" value="{{ old("schedules.{$weekday}.end_time", $schedule?->end_time ? substr($schedule->end_time, 0, 5) : '') }}"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @error('schedules')<div class="card-body pt-0"><div class="text-danger">{{ $message }}</div></div>@enderror
                <div class="card-footer text-end">
                    <button class="btn btn-primary" type="submit">Simpan jadwal</button>
                </div>
            </form>
        </div>
        <div class="col-12 col-xl-6" id="jaringan-tepercaya">
            <section class="card h-100">
                <div class="card-header"><h2 class="card-title">Jaringan absensi tepercaya</h2></div>
                <div class="card-body">
                    <p class="text-secondary">Absensi hanya dapat diakses dari alamat IP yang didaftarkan di sini. IP koneksi saat ini: <code>{{ $currentIp }}</code></p>
                    @if ($errors->has('ip_address') || $errors->has('label'))
                        <div class="alert alert-danger">{{ $errors->first('ip_address') ?: $errors->first('label') }}</div>
                    @endif
                    <form class="row g-2 mb-3" method="POST" action="{{ $adminPath }}/jam-kerja/perangkat">
                        @csrf
                        <div class="col-12 col-md-5">
                            <label class="form-label" for="trusted-ip">Alamat IP</label>
                            <input class="form-control" id="trusted-ip" name="ip_address" value="{{ old('ip_address', $currentIp) }}" required>
                        </div>
                        <div class="col-12 col-md-5">
                            <label class="form-label" for="trusted-ip-label">Nama perangkat/lokasi</label>
                            <input class="form-control" id="trusted-ip-label" name="label" value="{{ old('label') }}" maxlength="100">
                        </div>
                        <div class="col-12 col-md-2 d-flex align-items-end">
                            <button class="btn btn-primary w-100" type="submit">Tambah</button>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-vcenter">
                            <thead><tr><th>Alamat IP</th><th>Perangkat/lokasi</th><th></th></tr></thead>
                            <tbody>
                                @forelse ($trustedIps as $device)
                                    <tr>
                                        <td><code>{{ $device->ip_address }}</code></td>
                                        <td>{{ $device->label ?: '—' }}</td>
                                        <td class="text-end">
                                            <form method="POST" action="{{ $adminPath }}/jam-kerja/perangkat/{{ $device->id }}" onsubmit="return confirm('Hapus jaringan tepercaya ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-secondary">Belum ada jaringan yang terdaftar.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
        <div class="col-12 col-xl-6" id="hari-libur">
            <section class="card h-100">
                <div class="card-header"><h2 class="card-title">Hari libur desa</h2></div>
                <div class="card-body">
                    @if ($errors->has('date') || $errors->has('description'))
                        <div class="alert alert-danger">{{ $errors->first('date') ?: $errors->first('description') }}</div>
                    @endif
                    <form class="row g-2 mb-3" method="POST" action="{{ $adminPath }}/hari-libur">
                        @csrf
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="holiday-date">Tanggal</label>
                            <input class="form-control" id="holiday-date" name="date" type="date" value="{{ old('date') }}" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="holiday-description">Keterangan</label>
                            <input class="form-control" id="holiday-description" name="description" maxlength="180" value="{{ old('description') }}" required>
                        </div>
                        <div class="col-12 col-md-2 d-flex align-items-end">
                            <button class="btn btn-primary w-100" type="submit">Tambah</button>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-vcenter">
                            <thead><tr><th>Tanggal</th><th>Keterangan</th><th></th></tr></thead>
                            <tbody>
                                @forelse ($holidays as $holiday)
                                    <tr>
                                        <td>{{ $holiday->date->format('d-m-Y') }}</td>
                                        <td>{{ $holiday->description }}</td>
                                        <td class="text-end">
                                            <form method="POST" action="{{ $adminPath }}/hari-libur/{{ $holiday->id }}" onsubmit="return confirm('Hapus hari libur ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-secondary">Belum ada hari libur khusus.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $holidays->links('pagination::bootstrap-5') }}
                </div>
            </section>
        </div>
    </div>
@endsection

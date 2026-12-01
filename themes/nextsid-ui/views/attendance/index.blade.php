<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    @include('partials.village-pwa')
    <title>Absensi Perangkat Desa · {{ $village['name'] }} · NextSID</title>
    @include('partials.village-public-theme-assets')
</head>
<body>
    <main class="nextsid-auth-screen">
        <div class="nextsid-auth-panel">
            <div class="nextsid-auth-brand-wrap">
                @include('partials.village-auth-brand', ['homePath' => request()->attributes->get('village_home_path')])
            </div>
            <section class="card nextsid-auth-card">
                <div class="card-body">
                    <p class="nextsid-auth-eyebrow">Absensi Perangkat Desa</p>
                    <h1 class="card-title text-center mb-1">{{ $official->display_name }}</h1>
                    <p class="text-secondary text-center mb-4">{{ $official->position }} · {{ now()->translatedFormat('l, d F Y') }}</p>
                    @if (session('status'))
                        <div class="alert alert-success" role="status">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                    @endif
                    @if ($record)
                        <div class="nextsid-attendance-times">
                            <div>
                                <span>Waktu masuk</span>
                                <strong>{{ $record->check_in_at->format('H:i') }}</strong>
                            </div>
                            <div>
                                <span>Waktu pulang</span>
                                <strong>{{ $record->check_out_at?->format('H:i') ?? 'Belum tercatat' }}</strong>
                            </div>
                        </div>
                        @if ($record->check_out_at)
                            <div class="alert alert-success mt-3 mb-0">Absensi hari ini sudah lengkap.</div>
                        @elseif ($availability['available'])
                            <form method="POST" action="{{ $attendancePath }}/check-out" class="mt-4">
                                @csrf
                                <label class="form-label" for="check-out-reason">Keterangan pulang (opsional)</label>
                                <textarea class="form-control" id="check-out-reason" name="check_out_reason" rows="2" maxlength="500">{{ old('check_out_reason') }}</textarea>
                                <button class="btn btn-outline-primary w-100 mt-3" type="submit">Catat pulang</button>
                            </form>
                        @else
                            <div class="alert alert-warning mt-3 mb-0">{{ $availability['message'] }}</div>
                        @endif
                    @elseif ($availability['available'])
                        <div class="text-center">
                            <p class="text-secondary">Belum ada absensi masuk yang tercatat hari ini.</p>
                            <form method="POST" action="{{ $attendancePath }}/check-in">
                                @csrf
                                <button class="btn btn-primary btn-lg w-100" type="submit">Catat kehadiran masuk</button>
                            </form>
                        </div>
                    @else
                        <div class="alert alert-warning mb-0">{{ $availability['message'] }}</div>
                    @endif
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center gap-3">
                    <a href="{{ request()->attributes->get('village_home_path') }}">Portal desa</a>
                    <form method="POST" action="{{ $attendancePath }}/keluar">
                        @csrf
                        <button class="btn btn-sm btn-outline-secondary" type="submit">Keluar</button>
                    </form>
                </div>
            </section>
            <p class="nextsid-auth-note">Data absensi hanya dapat dicatat dari jaringan yang telah didaftarkan.</p>
        </div>
    </main>
</body>
</html>

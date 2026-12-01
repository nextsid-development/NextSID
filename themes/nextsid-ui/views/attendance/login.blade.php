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
                @include('partials.village-auth-brand', ['homePath' => $homePath])
            </div>
            <form class="card nextsid-auth-card" method="POST" action="{{ $attendancePath }}/masuk" autocomplete="on">
                @csrf
                <div class="card-body">
                    <p class="nextsid-auth-eyebrow">Perangkat Pemerintah Desa</p>
                    <h1 class="card-title text-center mb-1">Absensi Kehadiran</h1>
                    <p class="text-secondary text-center mb-4">{{ $village['name'] }}</p>
                    @if (session('status'))
                        <div class="alert alert-success" role="status">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                    @endif
                    @if ($availability['available'])
                        <div class="mb-3">
                            <label class="form-label" for="attendance-username">Email atau NIK perangkat</label>
                            <input class="form-control @error('username') is-invalid @enderror" id="attendance-username" name="username" value="{{ old('username') }}" autocomplete="username" required autofocus>
                        </div>
                        <div class="mb-2">
                            <label class="form-label" for="attendance-password">Kata sandi</label>
                            <input class="form-control @error('password') is-invalid @enderror" id="attendance-password" name="password" type="password" autocomplete="current-password" required>
                        </div>
                        @include('partials.captcha-challenge', ['captcha' => $captcha])
                        <div class="form-footer mt-4">
                            <button class="btn btn-primary w-100" type="submit">Masuk ke absensi</button>
                        </div>
                    @else
                        <div class="alert alert-warning mb-0" role="status">
                            <strong>Absensi belum dapat dibuka</strong>
                            <div>{{ $availability['message'] }}</div>
                            <small class="d-block mt-2">Hubungi administrator desa jika perangkat atau jaringan perlu didaftarkan.</small>
                        </div>
                    @endif
                </div>
            </form>
            <p class="nextsid-auth-note"><a href="{{ $homePath }}">Kembali ke portal {{ $village['name'] }}</a></p>
        </div>
    </main>
</body>
</html>

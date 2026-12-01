<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Masuk ke Layanan Mandiri {{ $village['name'] }} menggunakan NIK dan PIN.">
    <meta name="robots" content="noindex, nofollow">
    @include('partials.village-pwa')
    <title>Masuk Layanan Mandiri · {{ $village['name'] }} · NextSID</title>
    @include('partials.village-public-theme-assets')
</head>
<body>
    <main class="nextsid-auth-screen">
        <div class="nextsid-auth-panel">
            <div class="nextsid-auth-brand-wrap">
                @include('partials.village-auth-brand', ['homePath' => request()->attributes->get('village_home_path')])
            </div>
            <form class="card nextsid-auth-card" method="POST" action="{{ $servicePath }}/masuk" autocomplete="on">
                @csrf
                <div class="card-body">
                    <p class="nextsid-auth-eyebrow">Layanan warga</p>
                    <h1 class="card-title text-center mb-1">Masuk Layanan Mandiri</h1>
                    <p class="text-secondary text-center mb-4">Gunakan NIK dan PIN akun layanan Anda.</p>
                    @if (session('status'))
                        <div class="alert alert-success" role="status">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label" for="resident-nik">NIK</label>
                        <input class="form-control @error('nik') is-invalid @enderror" id="resident-nik" name="nik" inputmode="numeric" minlength="16" maxlength="16" value="{{ old('nik') }}" autocomplete="username" required autofocus>
                        @error('nik')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="resident-pin">PIN</label>
                        <input class="form-control @error('pin') is-invalid @enderror" id="resident-pin" name="pin" type="password" inputmode="numeric" minlength="6" maxlength="6" autocomplete="current-password" required>
                        @error('pin')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @include('partials.captcha-challenge', ['captcha' => $captcha])
                    <div class="form-footer mt-4">
                        <button class="btn btn-primary w-100" type="submit">Masuk</button>
                    </div>
                    <p class="text-secondary text-center mt-3 mb-0">Belum memiliki akun? <a href="{{ $servicePath }}/daftar">Daftar di sini</a></p>
                </div>
            </form>
            <p class="nextsid-auth-note"><a href="{{ request()->attributes->get('village_home_path') }}">Kembali ke portal {{ $village['name'] }}</a></p>
        </div>
    </main>
</body>
</html>

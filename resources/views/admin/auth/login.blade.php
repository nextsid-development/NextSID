<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Masuk ke panel administrasi pemerintahan {{ $village['name'] }}.">
    <meta name="robots" content="noindex, nofollow">
    @include('partials.village-pwa')
    <title>Masuk admin · {{ $village['name'] }} · NextSID</title>
    @vite(['resources/css/admin.css', 'resources/js/app.js'])
</head>
<body>
    <main class="nextsid-auth-screen">
        <div class="nextsid-auth-panel">
            <div class="nextsid-auth-brand-wrap">
                @include('partials.village-auth-brand', ['homePath' => request()->attributes->get('village_home_path')])
            </div>
            <form class="card nextsid-auth-card" method="POST" action="{{ $adminPath }}/login" autocomplete="on">
                @csrf
                <div class="card-body">
                    <h2 class="card-title text-center mb-1">Masuk admin desa</h2>
                    <p class="text-secondary text-center mb-4">{{ $village['name'] }}</p>
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            {{ $errors->first() }}
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="password">Kata sandi</label>
                        <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="current-password" required>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @include('partials.captcha-challenge', ['captcha' => $captcha])
                    <div class="form-footer">
                        <button class="btn btn-primary w-100" type="submit">Masuk</button>
                    </div>
                    <div class="text-center mt-3">
                        <a class="link-secondary" href="{{ request()->attributes->get('village_home_path') }}">Kembali ke portal publik</a>
                    </div>
                </div>
            </form>
            <p class="nextsid-auth-note">Akses khusus perangkat Pemerintah Desa {{ $village['name'] }}.</p>
        </div>
    </main>
</body>
</html>

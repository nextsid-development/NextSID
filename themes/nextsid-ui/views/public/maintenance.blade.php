<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    @include('partials.village-pwa')
    <title>Portal sementara tidak tersedia · {{ $village['name'] }} · NextSID</title>
    <style>
        :root { color-scheme: light; font-family: system-ui, sans-serif; color: #182433; background: #f4f6fa; }
        body { display: grid; min-height: 100vh; margin: 0; place-items: center; }
        main { box-sizing: border-box; width: min(100% - 2rem, 38rem); padding: 2rem; border: 1px solid #dce1e7; border-radius: .75rem; background: #fff; }
        h1 { margin-top: 0; font-size: 1.25rem; }
        p { line-height: 1.6; }
        a { color: #206bc4; }
    </style>
</head>
<body>
    <main>
        <h1>{{ $village['name'] }}</h1>
        <p>{{ $message }}</p>
        <p><a href="{{ $adminPath }}/login">Masuk ke admin desa</a></p>
    </main>
</body>
</html>

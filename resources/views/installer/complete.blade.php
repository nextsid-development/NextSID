<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>NextSID siap digunakan</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 20px; background: #f3f6fa; color: #182433; font-family: system-ui, sans-serif; }
        main { width: min(100%, 560px); padding: 36px; border: 1px solid #dce2ea; border-radius: 16px; background: white; text-align: center; }
        a { display: inline-block; margin-top: 14px; padding: 11px 18px; border-radius: 9px; background: #206bc4; color: white; text-decoration: none; font-weight: 700; }
        p { color: #667382; line-height: 1.55; }
    </style>
</head>
<body>
<main>
    <h1>NextSID siap digunakan</h1>
    <p>Tenant {{ $villageName }} berhasil disiapkan. Masuk menggunakan akun administrator {{ $adminEmail }}.</p>
    <p>Pastikan DNS dan domain sudah diarahkan ke folder publik aplikasi sebelum membagikan alamat situs.</p>
    <a href="{{ $loginUrl }}">Masuk ke dashboard</a>
</main>
</body>
</html>

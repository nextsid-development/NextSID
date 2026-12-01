<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Instalasi NextSID</title>
    <style>
        :root { color-scheme: light; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #182433; background: #f3f6fa; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 32px 16px; }
        main { width: min(100%, 840px); margin: 0 auto; }
        .card { background: #fff; border: 1px solid #dce2ea; border-radius: 16px; box-shadow: 0 12px 36px #18243312; padding: clamp(20px, 5vw, 40px); }
        h1 { margin: 0 0 8px; font-size: clamp(1.7rem, 5vw, 2.2rem); }
        h2 { margin: 28px 0 14px; font-size: 1.15rem; }
        p, .muted { color: #667382; line-height: 1.55; }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        label { display: block; font-size: .9rem; font-weight: 650; }
        input, textarea { width: 100%; margin-top: 6px; border: 1px solid #cbd4df; border-radius: 8px; padding: 11px 12px; font: inherit; }
        textarea { min-height: 76px; resize: vertical; }
        .full { grid-column: 1 / -1; }
        .checks { display: grid; gap: 8px; padding: 0; list-style: none; }
        .checks li { display: flex; justify-content: space-between; gap: 14px; border-bottom: 1px solid #edf0f4; padding: 8px 0; }
        .pass { color: #147d42; } .fail { color: #b42318; }
        .notice, .errors { border-radius: 9px; padding: 12px 14px; margin: 18px 0; }
        .notice { background: #fff8e6; border: 1px solid #f3d37a; color: #684f00; }
        .errors { background: #fff0ef; border: 1px solid #efb6b0; color: #8d1c14; }
        .errors ul { margin: 6px 0 0; padding-left: 20px; }
        .check { display: flex; align-items: flex-start; gap: 10px; font-weight: 500; }
        .check input { width: auto; margin: 3px 0 0; }
        button { border: 0; border-radius: 9px; padding: 12px 18px; color: white; background: #206bc4; font: inherit; font-weight: 700; cursor: pointer; }
        button:disabled { background: #8da8c5; cursor: not-allowed; }
        .actions { margin-top: 24px; display: flex; justify-content: flex-end; }
        @media (max-width: 620px) { body { padding: 14px 10px; } .grid { grid-template-columns: 1fr; } .full { grid-column: auto; } }
    </style>
</head>
<body>
<main>
    <section class="card">
        <p class="muted">Penyiapan pertama kali</p>
        <h1>Instal NextSID</h1>
        <img src="{{ asset('branding/nextsid-badge.webp') }}" alt="Logo NextSID" width="104" height="104" style="display:block;margin:20px auto;object-fit:contain">
        <p>Wizard ini menyiapkan database, migrasi inti, akun administrator pertama, dan tenant awal. Database yang sudah berisi tabel tidak akan ditimpa.</p>

        <h2>Pemeriksaan server</h2>
        <ul class="checks">
            @foreach ($requirements as $requirement)
                <li>
                    <span>{{ $requirement['label'] }}</span>
                    <strong class="{{ $requirement['passed'] ? 'pass' : 'fail' }}">
                        {{ $requirement['passed'] ? 'Siap' : 'Perlu diperbaiki' }} · {{ $requirement['message'] }}
                    </strong>
                </li>
            @endforeach
        </ul>

        @if ($errors->isNotEmpty())
            <div class="errors" role="alert">
                <strong>Instalasi belum dapat dilanjutkan.</strong>
                <ul>
                    @foreach ($errors as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (collect($requirements)->contains(fn (array $requirement): bool => ! $requirement['passed']))
            <div class="notice">
                Lengkapi persyaratan server terlebih dahulu. Paket aplikasi harus sudah mencakup dependensi PHP dan aset frontend yang dibangun sebelum wizard dijalankan.
            </div>
        @endif

        <form method="post" action="/install" autocomplete="off">
            <input type="hidden" name="installer_token" value="{{ $token }}">

            <h2>Kunci bootstrap installer</h2>
            <label>Kunci bootstrap installer
                <input name="installer_access_key" type="password" required minlength="32" maxlength="255" autocomplete="off">
            </label>
            <p class="muted">Masukkan kunci acak yang sudah disiapkan operator di konfigurasi server. Jangan kirim kunci melalui URL atau jaringan tanpa HTTPS.</p>

            <h2>Identitas tenant pertama</h2>
            <div class="grid">
                <label>Nama desa
                    <input name="name" value="{{ $values['name'] ?? '' }}" required maxlength="150" autocomplete="organization">
                </label>
                <label>Slug tenant
                    <input name="slug" value="{{ $values['slug'] ?? '' }}" required maxlength="63" pattern="[a-z0-9]+(-[a-z0-9]+)*" autocomplete="off" aria-describedby="slug-help">
                    <span class="muted" id="slug-help">Huruf kecil, angka, dan tanda hubung; slug “install” dicadangkan.</span>
                </label>
                <label class="full">URL utama aplikasi
                    <input name="app_url" type="url" value="{{ $values['app_url'] ?? '' }}" required placeholder="https://desa.example.id">
                </label>
                <label class="full">Domain tenant (opsional, pisahkan per baris)
                    <textarea name="domains" placeholder="desa.example.id">{{ $values['domains'] ?? '' }}</textarea>
                    <span class="muted">Jika dikosongkan, domain dari URL utama dipakai. Untuk akses domain lain, DNS dan virtual host harus diarahkan ke folder public aplikasi.</span>
                </label>
                <label>Kecamatan
                    <input name="district" value="{{ $values['district'] ?? '' }}" maxlength="150">
                </label>
                <label>Kabupaten
                    <input name="regency" value="{{ $values['regency'] ?? '' }}" maxlength="150">
                </label>
            </div>

            <h2>Koneksi database MySQL/MariaDB</h2>
            <div class="grid">
                <label>Host database
                    <input name="db_host" value="{{ $values['db_host'] ?? '127.0.0.1' }}" required maxlength="255" autocomplete="off">
                </label>
                <label>Port
                    <input name="db_port" type="number" min="1" max="65535" value="{{ $values['db_port'] ?? '3306' }}" required>
                </label>
                <label>Nama database kosong
                    <input name="database" value="{{ $values['database'] ?? '' }}" required maxlength="64" pattern="[A-Za-z0-9_]+" autocomplete="off">
                </label>
                <label>Pengguna database
                    <input name="db_username" value="{{ $values['db_username'] ?? '' }}" required maxlength="128" autocomplete="username">
                </label>
                <label class="full">Kata sandi database
                    <input name="db_password" type="password" maxlength="255" autocomplete="new-password">
                </label>
                <label class="full check">
                    <input name="create_database" type="checkbox" value="1" @checked(($values['create_database'] ?? '1') === '1')>
                    <span>Izinkan installer membuat database jika belum ada. Jika pengguna database tidak memiliki hak tersebut, buat database kosong di panel hosting lalu ulangi tanpa mencentang opsi ini.</span>
                </label>
            </div>

            <h2>Akun administrator desa</h2>
            <div class="grid">
                <label>Nama administrator
                    <input name="admin_name" value="{{ $values['admin_name'] ?? '' }}" required maxlength="150" autocomplete="name">
                </label>
                <label>Email login
                    <input name="admin_email" type="email" value="{{ $values['admin_email'] ?? '' }}" required maxlength="255" autocomplete="email">
                </label>
                <label>Kata sandi (minimal 12 karakter)
                    <input name="admin_password" type="password" required minlength="12" maxlength="255" autocomplete="new-password">
                </label>
                <label>Ulangi kata sandi
                    <input name="admin_password_confirmation" type="password" required minlength="12" maxlength="255" autocomplete="new-password">
                </label>
            </div>

            <h2>Kunci pengelola platform</h2>
            <div class="grid">
                <label>Kunci pengelola server (minimal 12 karakter)
                    <input name="platform_password" type="password" required minlength="12" maxlength="255" autocomplete="new-password">
                </label>
                <label>Ulangi kunci pengelola server
                    <input name="platform_password_confirmation" type="password" required minlength="12" maxlength="255" autocomplete="new-password">
                </label>
            </div>
            <p class="muted">Kunci terpisah dari akun desa. Simpan di tempat aman; kunci ini diminta saat memasang tenant tambahan dan hanya hash-nya yang disimpan.</p>

            <div class="notice">
                Kredensial database disimpan pada berkas .env di luar folder publik. Gunakan akun database yang hanya memiliki hak sesuai kebutuhan NextSID, bukan akun root pada hosting produksi.
            </div>
            <div class="actions">
                <button type="submit" @disabled(collect($requirements)->contains(fn (array $requirement): bool => ! $requirement['passed']))>Pasang NextSID</button>
            </div>
        </form>
    </section>
</main>
</body>
</html>

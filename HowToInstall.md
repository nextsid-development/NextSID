# Cara Memasang NextSID

> **Status:** belum ada paket rilis resmi. Panduan ini menjelaskan penggunaan wizard installer yang sudah ada dan cara menyiapkan lingkungan lokal. ZIP source dari repository belum dapat langsung dipasang oleh operator sampai paket lengkap disiapkan.

Panduan ini mencakup Laragon di Windows, Cloudflare Zero Trust Tunnel untuk domain milik sendiri, dan hosting cPanel. Operator desa mengisi wizard melalui browser; dependency PHP dan aset frontend harus sudah disiapkan sebelum aplikasi diunggah.

## Persyaratan

- PHP 8.4 atau lebih baru.
- Ekstensi PHP GD dengan dukungan WebP lossless.
- MySQL atau MariaDB serta ekstensi PHP `pdo_mysql`.
- Paket aplikasi lengkap yang berisi source PHP, folder `vendor/`, ikon aplikasi, dan aset hasil build di `public/build/manifest.json`.
- Folder aplikasi, `storage/app`, `bootstrap/cache`, dan—bila tautan belum ada—folder `public` dapat ditulis oleh PHP.
- Database kosong untuk setiap tenant. Akun koneksi aplikasi harus memiliki hak migrasi pada setiap database; hak `CREATE DATABASE` diperlukan hanya jika installer diminta membuat database.
- Domain dan HTTPS/sertifikat SSL untuk penggunaan publik.
- Sebelum `/install` dibuka dari jaringan, siapkan `NEXTSID_INSTALLER_KEY` acak minimal 32 karakter pada environment web server atau `.env`. Jangan masukkan kunci ke URL atau repository.

> **Penting:** installer web mengatur konfigurasi, database, migrasi, akun administrator, dan tenant. Installer tidak menjalankan Composer atau membangun aset JavaScript/CSS melalui HTTP. Menjalankan package manager dari halaman publik tidak aman. Karena belum ada paket rilis resmi, pengguna biasa perlu menunggu paket lengkap; source checkout biasa belum siap unggah.

## Metode 1: Laragon

1. Pasang Laragon, lalu pilih PHP 8.4+ dan MySQL/MariaDB melalui **Menu → PHP / MySQL**.
2. Tempatkan paket NextSID lengkap di `C:\laragon\www\nextsid`. Paket harus sudah berisi `vendor\` dan `public\build\manifest.json`; installer tidak mengunduh dependency.
3. Jalankan Apache dan MySQL dari Laragon. Pastikan Apache melayani folder `nextsid\public` (document root tidak boleh root source).
4. Buka HeidiSQL melalui Laragon dan buat **database kosong**—misalnya `nextsid_desa`—beserta akun MySQL yang punya hak pada database itu. Jangan gunakan database desa/produksi yang sudah ada.
5. Salin `.env.example` menjadi `.env` melalui File Explorer bila belum ada, lalu isi `NEXTSID_INSTALLER_KEY` dengan kunci acak minimal 32 karakter. Gunakan kunci yang berbeda untuk setiap instalasi dan jangan memakai kata sandi admin atau database.
6. Buka `http://nextsid.test/install` (atau alamat virtual host Laragon yang dibuat untuk folder tersebut). Untuk server publik, aktifkan HTTPS sebelum mengirim kunci ini.
7. Di wizard, masukkan kunci bootstrap yang disimpan di `.env`, lalu isi nama dan slug desa, alamat situs lokal, database yang dibuat pada langkah sebelumnya, akun admin desa, dan kunci pengelola platform. Biarkan pembuatan database nonaktif jika akun MySQL hanya diberi akses ke database yang sudah dibuat.
8. Tunggu pemeriksaan server dan migrasi selesai. Jika ada prasyarat gagal, ikuti pesan wizard sebelum mencoba lagi.
9. Masuk ke `/admin/login`, lalu lengkapi identitas, logo, wilayah, pengguna, modul, dan pengaturan portal.
10. Untuk tenant berikutnya, buat database kosong terpisah lalu gunakan menu **Pengaturan → Tenant/desa**. Jangan arahkan dua tenant ke database yang sama.
11. Akses lokal dapat diuji dengan domain Laragon atau slug tenant. Untuk akses publik sementara lewat domain milik sendiri, lanjutkan ke bagian Cloudflare Tunnel di bawah.

Pengembang yang membangun dari source dapat menyiapkan dependencies dan assets pada mesin pengembangan. Perintah build bukan bagian dari workflow operator desa dan tidak boleh dijalankan oleh endpoint web.

### Menyiapkan paket lokal dari source (untuk maintainer)

Langkah ini ditujukan untuk orang yang menyiapkan paket lengkap, bukan operator desa:

1. Pasang Composer, PHP 8.4+, Node.js, dan npm pada komputer build.
2. Dari folder source, jalankan `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction`.
3. Jalankan `npm ci` lalu `npm run build`.
4. Salin source aplikasi bersama folder `vendor\`, `public\build\`, dan `public\branding\` ke paket deploy.
5. Jangan masukkan `.env`, database/backup, folder tenant lokal, `storage\app\`, log, cache, `node_modules\`, atau checkpoint. Jangan menaruh token tunnel atau kredensial dalam paket.
6. Pastikan `public\` menjadi document root dan berkas upstream seperti `public\editor42\license.txt` tetap ikut di paket.

Belum ada workflow unduhan paket resmi atau GitHub Release. Source yang tersedia di repository publik dapat berubah dan belum dijanjikan sebagai paket siap hosting.

## Cloudflare Zero Trust Tunnel untuk domain sendiri

Tunnel berguna untuk mencoba portal lokal dari internet tanpa membuka port Apache/MySQL di router. Domain harus sudah ditambahkan ke akun Cloudflare, dan komputer Laragon harus tetap hidup serta tersambung ke internet selama uji coba.

1. Pastikan NextSID sudah berjalan lokal melalui Apache Laragon dan halaman `/install` atau portal tenant dapat dibuka dari komputer yang sama.
2. Tambahkan domain yang Anda miliki ke Cloudflare dan pastikan DNS domain aktif di akun tersebut.
3. Buka dashboard Cloudflare → **Networking → Tunnels** → **Create a tunnel**. Beri nama, pilih Windows, lalu ikuti instruksi untuk memasang `cloudflared` sebagai service atau menjalankan tunnel dari komputer Laragon.
4. Perintah instalasi yang dibuat Cloudflare memuat token rahasia tunnel. Jalankan hanya pada komputer sendiri, simpan dengan aman, dan jangan menaruh token itu di `.env.example`, source code, wiki, tangkapan layar publik, atau issue.
5. Tunggu status tunnel menjadi **Healthy**. Di tunnel yang sama, buka **Routes → Add route → Published application**. Pilih hostname seperti `desa.domain-anda.id` dan arahkan service ke origin Laragon, umumnya `http://127.0.0.1:80` (sesuaikan jika Apache memakai port lain).
6. Untuk tiap domain tenant tambahan, buat published application route ke origin aplikasi yang sama. Pastikan request `Host` dari hostname publik diteruskan ke Apache/Laravel; jangan menimpa semua hostname menjadi `localhost`, karena NextSID memilih tenant dari hostname.
7. Masukkan hostname publik dan URL `https://desa.domain-anda.id` pada tenant yang sesuai di installer atau **Pengaturan → Tenant/desa**. DNS/route Tunnel saja tidak mendaftarkan domain ke tenant.
8. Uji HTTPS dari jaringan seluler/perangkat lain. Jangan meneruskan port `3306`, jangan aktifkan debug publik, dan jangan membuka phpMyAdmin/HeidiSQL melalui tunnel.
9. Jika ingin membatasi portal untuk diri sendiri, gunakan aplikasi Cloudflare Access. Untuk halaman desa yang memang harus dapat diakses warga, jangan pasang kebijakan Access yang memblokir semua pengunjung.

Cloudflare dapat membuat DNS route ketika published application ditambahkan. Jika menyiapkan DNS manual, ikuti target CNAME yang ditampilkan Cloudflare untuk tunnel Anda; jangan menyalin UUID tunnel contoh dari dokumentasi. Lihat [panduan membuat remotely-managed tunnel](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/get-started/create-remote-tunnel/) dan [DNS Tunnel](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/routing-to-tunnel/dns/).

## Metode 2: Hosting cPanel

1. Siapkan paket rilis lengkap melalui File Manager atau mekanisme deploy hosting. Pastikan `vendor/` dan `public/build/manifest.json` termasuk di paket.
2. Tempatkan source aplikasi di direktori privat akun hosting, misalnya `/home/akun/nextsid`.
3. Atur document root domain ke `/home/akun/nextsid/public`. Jangan menjadikan root source aplikasi sebagai document root.
4. Aktifkan PHP 8.4+, ekstensi GD dengan dukungan WebP lossless, dan ekstensi `pdo_mysql`. Pastikan HTTPS aktif sebelum memasukkan kredensial database atau membuat akun.
5. Pada menu **MySQL Databases**, buat database kosong dan pengguna database. Berikan hak yang diperlukan pada database NextSID. Untuk database tenant tambahan, akun yang disimpan di `.env` juga harus diberi akses ke database baru; atau gunakan pilihan pembuatan database bila hak akun mendukungnya.
6. Pastikan `.env` dan folder `storage` tidak dapat diakses melalui web. Berikan izin tulis terbatas pada `.env`, `storage/app`, `bootstrap/cache`, dan bila diperlukan `public`.
7. Salin `.env.example` menjadi `.env` melalui File Manager bila belum ada, lalu atur `NEXTSID_INSTALLER_KEY` dengan kunci acak minimal 32 karakter pada `.env` atau environment PHP hosting. Hapus cache konfigurasi lama jika paket deploy memilikinya.
8. Buka `https://domain-desa.example.id/install`, masukkan kunci bootstrap, isi formulir, dan tunggu migrasi selesai. Jangan gunakan database yang sudah berisi tabel atau data lain.
9. Masuk ke `/admin/login`, lengkapi identitas desa, dan uji portal publik.
10. Untuk tenant berikutnya, buka **Pengaturan → Tenant/desa**, buat database terpisah, isi domain dan akun administrator baru, lalu masukkan kunci pengelola platform.
11. Tambahkan hostname/domain tenant baru di cPanel/DNS agar menuju document root aplikasi yang sama. Pastikan SSL berlaku untuk setiap domain.

### Jika cPanel tidak mengizinkan symlink

Saat pemasangan pertama, NextSID membuat `public/storage` yang mengarah ke `storage/app/public` jika belum tersedia. Jika hosting melarang symlink, proses instalasi akan berhenti dengan pesan yang jelas; hubungi dukungan hosting atau gunakan paket/konfigurasi yang mendukung penyajian aset publik dengan aman. Jangan menghapus folder `public/storage` yang sudah ada tanpa memeriksa isinya.

## Tentang installer dan keamanan

- `/install` hanya tersedia selama belum ada tenant terdaftar. Setelah konfigurasi pertama berhasil, endpoint instalasi ditutup.
- `/install` memerlukan `NEXTSID_INSTALLER_KEY` minimal 32 karakter yang disiapkan operator di luar form, dan dibatasi hingga 10 permintaan per menit. Token bertanda tangan juga kedaluwarsa; wizard pertama tidak menggunakan cookie sesi sebelum `APP_KEY` tersedia.
- Installer menetapkan `SESSION_SECURE_COOKIE=true` jika URL utama menggunakan HTTPS. Untuk produksi, gunakan HTTPS end-to-end atau terminasi TLS melalui proxy tepercaya; konfigurasi lokal HTTP mempertahankan nilai `false`.
- Installer tidak menimpa database yang sudah memiliki tabel. Jika proses terhenti setelah migrasi dimulai, ulangi dengan slug dan nama database yang sama agar status proses privat dapat digunakan untuk melanjutkan.
- Akun administrator desa dibuat untuk database tenant tersebut. Kunci pengelola platform adalah kredensial terpisah; hanya hash-nya yang disimpan di storage privat. Simpan kunci ini dengan aman dan jangan membagikannya ke semua operator.
- Tenant baru berada di `tenants/{slug}`. Tenant lama di folder root tetap dikenali untuk kompatibilitas. Database MySQL tidak disimpan dalam folder source.
- Data sensitif—`.env`, cadangan database, database SQLite, konfigurasi tenant, unggahan publik/privat, dan checkpoint—dikecualikan dari aturan Git. Tetap periksa daftar berkas sebelum membuat arsip atau rilis.
- Selalu siapkan backup terpisah sebelum mengubah skema database produksi. Migration installer hanya untuk database tenant kosong atau proses pemasangan NextSID yang tercatat sedang berlangsung.

## Masalah umum

- **Kembali ke installer:** belum ada `village.json` yang dapat dibaca pada direktori tenant.
- **HTTP 404 pada `/install`:** installer sudah terkunci karena tenant terdaftar. Gunakan dashboard, bukan wizard pertama.
- **Koneksi database gagal:** periksa host, port, nama database, kredensial, hak akses, serta ketersediaan `pdo_mysql`.
- **Database sudah berisi tabel:** gunakan database kosong. NextSID sengaja tidak mengambil alih database yang tidak dikenal.
- **Aset frontend belum tersedia:** gunakan paket rilis yang sudah dibangun dan memuat `public/build/manifest.json`.
- **Gambar/unggahan tidak tampil:** pastikan `public/storage` terhubung ke `storage/app/public` dan direktori storage tenant dapat ditulis.
- **Domain menampilkan tenant yang salah atau 404:** periksa DNS, document root, header `Host`, dan daftar domain tenant.

Jangan mengirim `.env`, kredensial, backup database, file penduduk, atau unggahan desa kepada issue tracker atau repository publik.

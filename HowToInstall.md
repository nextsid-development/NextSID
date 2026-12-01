# Cara Memasang NextSID

Panduan ini mencakup Laragon di Windows dan hosting cPanel. Operator desa menjalankan konfigurasi aplikasi melalui browser; instalasi paket PHP dan aset frontend harus sudah disiapkan sebelumnya dalam paket rilis.

## Persyaratan

- PHP 8.3 atau lebih baru.
- MySQL atau MariaDB serta ekstensi PHP `pdo_mysql`.
- Paket aplikasi lengkap yang berisi source PHP, folder `vendor/`, dan aset hasil build di `public/build/manifest.json`.
- Folder aplikasi, `storage/app`, `bootstrap/cache`, dan—bila tautan belum ada—folder `public` dapat ditulis oleh PHP.
- Database kosong untuk setiap tenant. Akun koneksi aplikasi harus memiliki hak migrasi pada setiap database; hak `CREATE DATABASE` diperlukan hanya jika installer diminta membuat database.
- Domain dan HTTPS/sertifikat SSL untuk penggunaan publik.

> **Penting:** installer web mengatur konfigurasi, database, migrasi, akun administrator, dan tenant. Installer tidak menjalankan Composer atau membangun aset JavaScript/CSS dari source melalui HTTP. Menjalankan package manager dari halaman publik tidak aman. Untuk pemasangan tanpa terminal, gunakan paket rilis yang sudah mencakup `vendor/` dan `public/build/`. Source checkout biasa belum menjadi paket rilis siap unggah sampai proses packaging resmi disiapkan.

## Metode 1: Laragon

1. Pasang Laragon dengan PHP 8.3+ dan MySQL/MariaDB.
2. Salin paket rilis lengkap ke folder proyek, misalnya `C:\laragon\www\nextsid`.
3. Pastikan virtual host atau konfigurasi Apache mengarah ke folder `nextsid\public`, bukan root proyek.
4. Jalankan Apache dan MySQL/MariaDB dari Laragon.
5. Buka alamat lokal proyek, misalnya `http://nextsid.test/install`.
6. Isi nama desa, slug, URL utama, domain bila tersedia, koneksi database, akun administrator desa, serta kunci pengelola platform. Pilih pembuatan database hanya jika akun MySQL memiliki hak tersebut.
7. Setelah instalasi selesai, masuk melalui `/admin/login`. Perbarui identitas desa, logo, data wilayah, pengguna, modul, dan pengaturan publik.
8. Untuk memasang desa lain, buka **Pengaturan → Tenant/desa**. Siapkan database kosong baru atau berikan akun koneksi akses ke database tersebut, lalu masukkan kunci pengelola platform.
9. Akses melalui domain yang telah dipetakan atau jalur slug (`/{slug}`) untuk pengujian. Setiap domain tambahan harus diarahkan ke aplikasi yang sama dan didaftarkan pada tenant yang tepat.
10. Jika memakai Cloudflare Tunnel, teruskan setiap hostname publik ke origin yang sama dan pertahankan header `Host` yang benar agar NextSID dapat memilih tenant.

Pengembang yang membangun dari source dapat menyiapkan dependencies dan assets pada mesin pengembangan. Perintah build bukan bagian dari workflow operator desa dan tidak boleh dijalankan oleh endpoint web.

## Metode 2: Hosting cPanel

1. Siapkan paket rilis lengkap melalui File Manager atau mekanisme deploy hosting. Pastikan `vendor/` dan `public/build/manifest.json` termasuk di paket.
2. Tempatkan source aplikasi di direktori privat akun hosting, misalnya `/home/akun/nextsid`.
3. Atur document root domain ke `/home/akun/nextsid/public`. Jangan menjadikan root source aplikasi sebagai document root.
4. Aktifkan PHP 8.3+ dan ekstensi `pdo_mysql`. Pastikan HTTPS aktif sebelum memasukkan kredensial database atau membuat akun.
5. Pada menu **MySQL Databases**, buat database kosong dan pengguna database. Berikan hak yang diperlukan pada database NextSID. Untuk database tenant tambahan, akun yang disimpan di `.env` juga harus diberi akses ke database baru; atau gunakan pilihan pembuatan database bila hak akun mendukungnya.
6. Pastikan `.env` dan folder `storage` tidak dapat diakses melalui web. Berikan izin tulis terbatas pada `.env`, `storage/app`, `bootstrap/cache`, dan bila diperlukan `public`.
7. Buka `https://domain-desa.example.id/install`, isi formulir, dan tunggu migrasi selesai. Jangan gunakan database yang sudah berisi tabel atau data lain.
8. Masuk ke `/admin/login`, lengkapi identitas desa, dan uji portal publik.
9. Untuk tenant berikutnya, buka **Pengaturan → Tenant/desa**, buat database terpisah, isi domain dan akun administrator baru, lalu masukkan kunci pengelola platform.
10. Tambahkan hostname/domain tenant baru di cPanel/DNS agar menuju document root aplikasi yang sama. Pastikan SSL berlaku untuk setiap domain.

### Jika cPanel tidak mengizinkan symlink

Saat pemasangan pertama, NextSID membuat `public/storage` yang mengarah ke `storage/app/public` jika belum tersedia. Jika hosting melarang symlink, proses instalasi akan berhenti dengan pesan yang jelas; hubungi dukungan hosting atau gunakan paket/konfigurasi yang mendukung penyajian aset publik dengan aman. Jangan menghapus folder `public/storage` yang sudah ada tanpa memeriksa isinya.

## Tentang installer dan keamanan

- `/install` hanya tersedia selama belum ada tenant terdaftar. Setelah konfigurasi pertama berhasil, endpoint instalasi ditutup.
- Token instalasi bertanda tangan dan kedaluwarsa; wizard pertama tidak menggunakan cookie sesi sebelum `APP_KEY` tersedia.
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

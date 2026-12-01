# Tentang NextSID

NextSID adalah aplikasi layanan dan administrasi pemerintahan desa berbasis web yang mulai dikembangkan pada **1 Desember 2026**. Proyek ini dibuka untuk pengembangan publik, tetapi **belum memiliki rilis atau paket instalasi resmi**. Tujuannya membantu desa mengelola data, pelayanan warga, administrasi, dan informasi publik dengan alur yang akrab bagi pengguna OpenSID Umum, tetapi dengan fondasi multi-tenant, antarmuka modern, dan ruang pengembangan yang lebih terbuka.

NextSID bukan proyek yang sudah menyelesaikan seluruh fitur OpenSID. Aplikasi masih dibangun bertahap. Menu atau workflow yang belum selesai harus tetap diberi status **Segera**, dan kesamaan nama atau tampilan tidak boleh dianggap sebagai bukti bahwa alurnya telah setara.

## Arah proyek

- **Core gratis dan terbuka.** Fitur inti NextSID direncanakan tetap dapat digunakan tanpa biaya berlangganan, aktivasi berbayar, atau penguncian fungsi penting.
- **Kompatibilitas workflow.** Struktur menu, istilah, hierarki data, validasi, dan langkah kerja OpenSID Umum menjadi acuan kompatibilitas. NextSID menggunakan rancangan dan implementasinya sendiri; integrasi atau migrasi data harus menghormati lisensi dan atribusi sumber masing-masing.
- **Satu instalasi, banyak tenant.** Setiap desa memiliki konfigurasi, domain, database, sesi, aset, identitas, dan pengaturan sendiri. Pemisahan database wajib diuji agar informasi tidak lintas desa.
- **Dapat digunakan secara mandiri.** Paket rilis yang lengkap menyediakan wizard web untuk menyiapkan tenant pertama dan dashboard untuk mendaftarkan tenant berikutnya tanpa menjalankan perintah server oleh operator desa.
- **Ekosistem pengembang.** Tema, modul, dan widget yang tidak termasuk core dapat dikembangkan secara independen. Pengembang boleh menawarkan ekstensi berbayar sesuai lisensi dan ketentuan keamanan NextSID; hal itu tidak mengubah komitmen gratis untuk core.
- **Mudah dirawat.** Menu yang belum berfungsi tidak disamarkan sebagai fitur siap pakai. Perubahan perlu diuji, dicatat pada checkpoint, dan didokumentasikan untuk pengembang manusia maupun alat bantu AI.

## Teknologi dan arsitektur

NextSID menggunakan Laravel, PHP, Blade, MySQL/MariaDB, Vite, dan Tabler. Tema publik bawaan bernama `nextsid-ui`. Sumber tema bawaan berada dalam paket `themes/nextsid-ui`, sedangkan konfigurasi tenant baru disimpan di `tenants/{slug}/village.json`. Konfigurasi tenant lama pada folder root tetap dibaca demi kompatibilitas.

Setiap tenant menggunakan database tersendiri. Aset publik dan privat disimpan pada storage tenant; paket dan data lokal tidak boleh dimasukkan ke repository publik. Logo tenant digunakan pada favicon, ikon PWA, splash screen, dan dashboard jika tersedia; identitas NextSID hanya menjadi fallback ketika tenant belum memiliki logo. Tema pihak ketiga dibatasi pada kontrak aset yang aman—file ZIP tidak boleh mengeksekusi PHP, Blade, atau JavaScript yang tidak dipercaya.

Kode dan logo asli NextSID dilisensikan berdasarkan MIT; teks lisensi lengkap ada di [LICENSE](./LICENSE). Lisensi MIT NextSID tidak menggantikan lisensi Laravel, Editor42, paket Composer/npm, atau aset pihak ketiga. Pertahankan setiap pemberitahuan lisensi upstream saat membuat paket distribusi. Header sumber singkat untuk berkas baru tersedia di [CONTRIBUTING.md](./CONTRIBUTING.md); seluruh teks MIT tidak perlu disalin berulang ke setiap berkas.

## Kondisi pengembangan

Fitur yang telah diuji dan fitur yang masih belum tersedia dijelaskan pada [README.md](./README.md). README bukan sertifikasi bahwa semua workflow OpenSID telah selesai. Parity perlu dinilai per modul melalui perbandingan layar, alur, validasi, hak akses, impor/ekspor, isolasi tenant, dan pengujian.

## Dokumen proyek

- [README.md](./README.md) — gambaran workflow, struktur tenant, fitur yang ada, dan status yang belum selesai.
- [HowToInstall.md](./HowToInstall.md) — persiapan Laragon, Cloudflare Tunnel, dan hosting cPanel.
- [NextSID-Manifesto.md](./NextSID-Manifesto.md) — motivasi dan komitmen pengembangan.
- [CONTRIBUTING.md](./CONTRIBUTING.md) — kontribusi, atribusi, dan header sumber.

Repositori publik digunakan untuk mencatat perubahan dan diskusi; belum ada GitHub Release. Arsip source saat ini tidak dijanjikan siap unggah ke hosting sampai paket dependensi dan aset frontend disiapkan. Sebelum distribusi, periksa kembali lisensi dependensi serta pastikan `.env`, database, konfigurasi, unggahan, dan identitas tenant tidak ikut terkirim.

# NextSID v26.12.0.0

<p align="center"><img src="public/branding/nextsid-badge.png" alt="NextSID — Bersama Membangun Desa Digital" width="180"></p>

> **Status: pengembangan publik, belum ada rilis.** Angka versi ini adalah versi pengembangan, bukan tag atau paket rilis. NextSID mulai dikembangkan pada **1 Desember 2026**.

NextSID adalah aplikasi layanan dan administrasi desa berbasis Laravel. Proyek ini dimulai dengan skema data baru; tidak ada database OpenSID lama yang diimpor.
Versi mengikuti format `YY.MM.PATCH.BUILD`; `26.12.0.0` menandai jalur pengembangan Desember 2026. Versi aplikasi dapat diubah melalui `APP_VERSION`.

Dokumen: [Tentang NextSID](./About.md) · [Cara memasang](./HowToInstall.md) · [Manifesto](./NextSID-Manifesto.md) · [Kontribusi](./CONTRIBUTING.md) · [Kebijakan keamanan](./SECURITY.md) · [Lisensi](./LICENSE) · [Pemberitahuan pihak ketiga](./THIRD-PARTY-NOTICES.md) · [Wiki pengembang](https://github.com/nextsid-development/nextsid-development.github.io)

## Preview dan demo

- **Portal yang sudah berjalan:** [Desa Karangtawang](https://karangtawang.syah.my.id). Situs ini menunjukkan NextSID yang saat ini digunakan; tautan login demo di bawah bukan untuk situs ini.
- **Demo publik Desa Demo:** [demo-nextsid.syah.my.id](https://demo-nextsid.syah.my.id/). Demo berisi enam keluarga, 30 penduduk, dan enam perangkat desa dengan data serta avatar ilustratif fiktif.
- **Akun bersama demo:** `admin@admin.com` · kata sandi `nextsid1234`. Akun ini hanya untuk tenant demo publik, bukan untuk tenant desa lain. Siapa pun dapat masuk dan mengubah isi demo; jangan masukkan data pribadi/rahasia atau gunakan kata sandi tersebut di tempat lain. Isi demo dapat berubah kapan saja.

Untuk menyiapkan tenant demo terisolasi yang databasenya sudah dibuat, jalankan `php artisan demo:migrate` lalu `php artisan demo:seed` dari server aplikasi. Kedua perintah hanya menerima tenant bernama `Desa Demo`, slug `demo`, dan database bersufiks `_demo`; perintah seed memperbarui akun, identitas Kuningan, enam keluarga fiktif, 30 penduduk, enam perangkat desa, serta avatar WebP ilustratif. Perintah ini tidak membuat tenant atau database.

## Fondasi

- Laravel 13 dan PHP 8.4 atau lebih baru.
- Penyajian gambar publik membutuhkan ekstensi PHP GD dengan dukungan WebP lossless; JPEG, PNG, GIF statis, dan logo tenant tetap disimpan sebagai sumber lalu dikirim sebagai WebP untuk browser yang mendukungnya. Animasi GIF/APNG dan ikon instalasi PWA dipertahankan dalam format asal agar animasi dan kompatibilitas instalasi tidak rusak.
- NextSID mengikuti perilaku, struktur menu, istilah, hierarki data, dan alur OpenSID Umum agar desa yang bermigrasi tidak mengalami kejutan. OpenSID Umum v2607.0.1 menjadi baseline kompatibilitas utama.
- Susunan navigasi mengikuti induk/submenu OpenSID, bukan mempromosikan tiap route menjadi tautan sidebar. Contoh: Lokasi Kantor Desa dan Peta Wilayah Desa diakses dari halaman Identitas Desa, bukan ditumpuk sebagai menu sejajar di Info Desa.
- Prioritaskan kesamaan label, urutan, layar, langkah kerja, validasi, dan makna data OpenSID sebelum menambah pola baru. Route atau CRUD saja bukan bukti parity; fitur yang belum mengikuti alur rujukan tetap ditandai `Segera` dan tidak boleh diklaim selesai.
- Antarmuka dasar bernama `nextsid-ui` memakai Tabler modern, responsif, dapat dipasang sebagai PWA, mendukung mode gelap, dan memiliki tata letak super-app yang ramah sentuhan pada perangkat mobile.
- Antarmuka desktop harus modern dan produktif, tetapi tetap mirip alur OpenSID. Tidak ada menu yang boleh dianggap aktif sebelum workflow, validasi, otorisasi, isolasi tenant, perilaku publik, dan pengujian tersedia; fitur yang belum ada ditandai `Segera`.
- Navigasi dashboard diringkas dalam lima kategori — Data Desa, Pelayanan Warga, Tata Kelola, Website & Informasi, dan Pengaturan Sistem. Subbagian lama, izin per modul, pembatasan akun, dan status aktivasi tenant tetap dipertahankan.
- Fondasi NextSID harus dapat digunakan pemerintah desa di seluruh Indonesia untuk berbagai skala dan jenis desa, termasuk jaringan terbatas, perangkat lama, serta deployment multi-desa.
- Tema, modul, widget, dan integrasi pihak ketiga harus memiliki kontrak dokumentasi dan pemaketannya; ekosistem gratis maupun premium diperbolehkan. Eksekusi PHP/Blade dihasilkan administrator atau tema pihak ketiga tidak boleh dijalankan tanpa sandbox, validasi, atau mekanisme izin yang aman.
- Favicon, ikon PWA 192/512, splash screen, dan logo dashboard mengikuti logo identitas tenant jika tersedia; logo NextSID menjadi fallback untuk instalasi kosong atau tenant tanpa logo. Nama aplikasi terpasang mengikuti identitas desa (`Desa <nama desa>`), dan title admin mengikuti nama tenant. Splash screen menampilkan nama desa serta tautan `NextSID UI v1.0.0` dan `NextSID v26.12.0.0` ke repositori masing-masing. Tema NextSID UI menyediakan banner perayaan tahunan dengan hitung mundur berdasarkan kalender lokal tanpa API eksternal; banner dapat dinonaktifkan dan gambarnya dapat diganti melalui pengaturan tema per desa. Ajakan instalasi browser diulang satu jam setelah ditolak dan tersedia fallback offline statis. `worker.js` menjadi service worker utama; `service-worker.js` tetap tersedia sebagai alias kompatibilitas. Respons berisi data desa tidak disimpan ke cache.
- Koneksi MySQL dipilih per request berdasarkan desa yang diakses. Nama cookie sesi dan prefix cache juga dipisahkan per desa.
- Tenant baru memiliki konfigurasi di `tenants/{slug}/village.json`; registry masih membaca konfigurasi lama di folder root untuk kompatibilitas.
- Ekstensi aset dipisahkan per tenant di `storage/app/public/villages/{slug}/themes`, `modules`, dan `widgets`; direktori ini dibuat saat tenant menerima request. Preferensi tema, modul, dan widget tetap berada di database tenant masing-masing.
- Desa dipilih melalui domain yang terdaftar atau slug folder (`/nama-desa`); domain yang tidak dikenali tidak diarahkan ke database desa lain.
- Nama database didefinisikan per desa. Kredensial koneksi bersama dikelola melalui `.env`, bukan disimpan di folder desa.
- Login admin dan data penduduk memakai database desa yang sedang aktif.

Contoh konfigurasi:

```json
{
  "name": "Desa Contoh",
  "database": "nextsid_desa_contoh",
  "domains": [
    "desa-contoh.example.id"
  ],
  "district": "",
  "regency": ""
}
```

Setiap domain harus diarahkan oleh DNS dan web server ke folder `public` aplikasi yang sama, lalu dicantumkan dalam `domains` pada konfigurasi desa pemiliknya. `NEXTSID_DEFAULT_VILLAGE` hanya menjadi fallback untuk host yang sama dengan `APP_URL`; host desa tambahan harus dipetakan secara eksplisit. Contoh domain dalam berkas konfigurasi perlu diganti dengan domain yang benar-benar dimiliki dan memiliki DNS/SSL aktif. Desa dapat dibuka melalui `/{slug-desa}` untuk pengujian berbasis slug; domain yang tidak dikenali tidak diarahkan ke database desa lain.

Untuk Cloudflare Tunnel atau reverse proxy, arahkan semua hostname tenant ke origin aplikasi yang sama tanpa path prefix dan pertahankan header `Host` yang benar agar NextSID dapat memilih tenant. DNS dan SSL harus aktif untuk setiap domain.

Tenant pertama dipasang melalui `/install` saat belum ada tenant terdaftar. Sebelum membuka wizard, operator menyiapkan `NEXTSID_INSTALLER_KEY` acak minimal 32 karakter di environment server atau `.env`; installer juga dibatasi laju permintaannya dan otomatis ditutup setelah tenant terdaftar. Tenant berikutnya ditambahkan dari **Pengaturan → Tenant/desa**; setiap tenant memakai database sendiri. Folder tenant baru dikecualikan dari Git.

## Menjalankan aplikasi

### Pengguna/operator desa

Belum ada paket rilis resmi atau GitHub Release. Installer web sudah tersedia di `/install`, tetapi memerlukan `vendor/` dan `public/build/manifest.json`; unduhan ZIP source saja belum siap dipasang langsung. Setelah paket lengkap tersedia, operator cukup membuat database kosong, mengunggah paket dengan document root ke `public`, lalu mengikuti wizard. Wizard menyiapkan konfigurasi, migrasi, admin pertama, dan tenant awal. Panduan lokal Laragon, hosting, dan Cloudflare Tunnel ada di [HowToInstall.md](./HowToInstall.md).

Wizard tidak menjalankan Composer atau membangun JavaScript/CSS melalui HTTP. Source checkout biasa belum menjadi paket siap unggah sampai dependencies dan aset frontend disiapkan lebih dahulu.

### Pengembang

Pengembang dapat menyiapkan source dan aset dengan tool lokal:

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan storage:link
npm install
npm run build
php artisan serve
```

Untuk pemasangan manual atau pengujian pengembang, siapkan database kosong dan kredensial di `.env`, lalu jalankan:

```bash
php artisan villages:migrate
```

Perintah migrasi menjalankan skema tertunda pada tenant yang terdaftar. Perintah `php artisan village:admin {slug}` tetap tersedia untuk pemulihan/pengembangan dan meminta nama, email, serta kata sandi secara interaktif. Login tersedia di `/admin/login` pada domain tenant dan `/{slug}/admin/login` melalui jalur slug.

Dashboard admin Tabler saat ini menyediakan:

- Beranda admin Tabler yang lebih padat memuat kartu ringkasan penduduk aktif/nonaktif, keluarga, perangkat, surat draf/terbit bulan ini, komposisi jenis kelamin dan umur, jumlah wilayah kecil/RW/RT, antrean surat/komentar, aktivitas penduduk terbaru, surat terbaru, serta pintasan administrasi. Nilai dihitung dari database tenant aktif; notifikasi komentar, permohonan surat, pendaftar layanan mandiri, dan pesan warga mengikuti izin akun serta status modul tenant. Sidebar desktop dapat diciutkan, preferensinya disimpan per perangkat, dan navigasi grup tetap dapat dibuka dari mode ringkas. Header admin menyediakan kontrol ukuran teks, monokrom, tema gelap/terang, dan lonceng notifikasi SVG. Header publik menggabungkan pengaturan tema, ukuran tampilan, monokrom, dan warna aksen dalam satu menu agar navigasi tetap ringkas; preferensi tampilan disimpan per perangkat.
- Pengguna desa: administrator dapat membuat akun administrator/operator, mengubah status, dan memperbarui kata sandi. Operator dapat mengelola modul operasional tetapi tidak dapat mengelola akun atau identitas desa. Akun disimpan dalam database tenant masing-masing; password minimal 12 karakter.
- Tenant: saat belum ada tenant, wizard web `/install` menyiapkan tenant awal, menguji prasyarat, membuat/menjalankan migrasi pada database kosong, dan membuat admin pertama. Dashboard **Pengaturan → Tenant/desa** menambahkan tenant terpisah. Pemasangan tenant tambahan memerlukan kunci pengelola platform yang terpisah; hash-nya disimpan di storage privat. Domain, slug, dan database tidak dapat dipakai untuk mengakses data tenant lain.
- Pemerintah Desa: cari perangkat berdasarkan NIK, nama, jabatan, NIP, atau kontak; pilih penduduk melalui pencarian NIK/nama, termasuk data penduduk berstatus nonaktif, atau catat orang yang tidak terdata. Kelola jabatan, kontak, urutan, dan status tampil; perangkat aktif ditampilkan pada portal publik desa.
- Status Desa: tampilkan skor, kategori, identitas, dan indikator IDM per tahun serta skor SDGs dan tujuan-tujuannya dari layanan Kemendesa. Data disimpan dalam cache desa, dapat diperbarui oleh administrator, dan memerlukan Kode Desa/Kode BPS pada Identitas Desa.
- Identitas desa: pengelolaan nama, sebutan wilayah (misalnya Desa/Nagari/Gampong), sebutan wilayah kecil (misalnya Dusun/Korong/Luak), kode wilayah, kontak, pejabat, lambang/foto kantor, dan profil ekologi, internet, serta adat per desa. Sebutan ini digunakan pada nama aplikasi PWA, judul administrasi, dan pengelolaan wilayah.
- Identitas desa juga memuat Lokasi Kantor Desa (penanda dapat digeser atau koordinat diisi langsung, termasuk penentuan lokasi perangkat) dan Peta Wilayah Desa (gambar/sunting satu atau beberapa poligon, atur warna, simpan atau kosongkan batas).
- Kependudukan: menu terkelompok untuk data penduduk, data keluarga, wilayah administratif dengan sebutan lokal → RW → RT, serta impor/ekspor Excel.
- Buku Administrasi Desa: Buku Rekapitulasi Jumlah Penduduk merangkum jumlah data aktif/tidak aktif, penduduk aktif menurut jenis kelamin, kelompok umur, dan dusun; laporan dapat dicetak dan tidak menampilkan identitas pribadi.
- Admin Web (tahap bertahap): kategori artikel mendukung kategori induk/subkategori, urutan, status aktif, dan slug unik. Artikel dapat disimpan sebagai draf, diterbitkan terjadwal, ditandai sebagai pilihan, dicari, diedit, dan dihapus. Gambar utama artikel dapat diunggah untuk tampilan artikel dan sumber slider; isi teks tetap di-escape agar HTML tidak dijalankan. Slider dapat memakai gambar artikel terbaru, artikel pilihan, atau album galeri dengan jumlah 1–20 gambar, lalu tampil di beranda dengan kontrol manual dan dukungan reduced motion. Menu navigasi publik mendukung susunan bertingkat, tautan internal/HTTP(S), dan pengurutan. Media sosial mendukung tautan dan ikon gambar per desa. Teks berjalan dapat berupa teks, tautan HTTP(S), atau artikel terbit. Galeri mendukung album serta foto unggahan atau URL, keterangan, urutan, dan status publik; album/foto ditampilkan pada `/galeri`. Widget mendukung pengurutan, status, widget khusus berbasis teks/gambar, dan pengaturan tampilan nama/jabatan aparatur desa. Widget yang belum memiliki modul publik tetap ditandai “Segera” dan tidak dapat diaktifkan; widget khusus tidak mengeksekusi Blade/kode masukan admin. Komentar artikel dapat dikirim publik, dimoderasi, diedit, disetujui/disembunyikan, dibalas, dan dihapus oleh admin; artikel dapat menonaktifkan komentar. Komentar dilindungi CAPTCHA hitung sederhana yang terikat sesi dan hanya dapat digunakan sekali, selain pembatasan 5 kiriman per menit. Pengunjung dihitung satu kali per sesi desa per hari tanpa menyimpan alamat IP, dengan ringkasan hari/minggu/bulan/tahun dan rekap per periode. Pengaturan Admin Web mengatur jumlah artikel per halaman (1–50), dengan nilai awal 8. Opsi privasi daftar Bantuan OpenSID menunggu tersedianya modul Bantuan publik di NextSID.
- Info Sistem tersedia untuk administrator desa di `/admin/info-sistem` sebagai halaman diagnostik read-only: versi/runtime, ekstensi PHP yang dibutuhkan, dan status akses direktori. Halaman tidak menampilkan rahasia atau kredensial; log mentah dan aksi pemeliharaan belum disediakan.
- Pengaturan Aplikasi tersedia untuk administrator di `/admin/aplikasi` untuk mengaktifkan atau menonaktifkan portal publik per desa dan mengatur pesan pemeliharaan. Saat dinonaktifkan, halaman publik mengembalikan HTTP 503 dan tidak mencatat kunjungan; login serta admin tetap dapat digunakan. Pengaturan server offline/hosting OpenSID lainnya belum tersedia.
- Modul tersedia untuk administrator di `/admin/modul`. Katalog modul disimpan pada database desa, modul bawaan yang telah tersedia dapat diaktifkan atau dinonaktifkan, menu yang dinonaktifkan disembunyikan, dan akses langsung ditolak. Modul yang belum tersedia tetap ditandai `Segera` dan tidak dapat diaktifkan sampai implementation dan pengujian selesai. Modul tema/pihak ketiga akan memakai kontrak integrasi yang terbatas dan aman.
- Dashboard admin menyediakan workflow Kehadiran perangkat desa: akun harus ditautkan ke perangkat aktif, admin mengatur jadwal mingguan/hari libur dan IP jaringan tepercaya, lalu perangkat mencatat masuk/pulang dan admin melihat rekap harian. Halaman `/kehadiran` menolak perangkat/jaringan yang belum didaftarkan atau di luar jadwal; modul dapat dinonaktifkan di `/admin/modul`.
- Halaman masuk admin, Layanan Mandiri, dan Kehadiran memakai layout responsif terpusat, logo identitas desa, dan CAPTCHA hitung sederhana yang terikat sesi serta hanya dapat digunakan sekali; pembatasan laju tetap berlaku. Komentar artikel juga memakai CAPTCHA. Layanan Mandiri tetap memakai NIK/PIN dan alur pendaftaran/persetujuan yang telah ada; login absensi memakai email atau NIK akun perangkat desa.
- Layanan Mandiri kini memiliki pendaftaran dan persetujuan admin, login NIK/PIN, ubah PIN, serta keluar. Pencocokan identitas/KK digunakan saat mendaftar; tiga bukti gambar dan PIN hash disimpan secara privat/aman. Kotak Pesan mendukung pesan masuk/keluar warga, kirim pesan oleh admin, balasan, status baca, arsip admin, dan batas kirim satu pesan per warga setiap 60 detik. Warga dapat menyimpan, mengunduh, dan menghapus dokumen pribadi PDF/JPG/PNG maksimal 5 MB; berkas disimpan privat dan akses hanya untuk akun pemilik. Administrator menghubungkan setiap jenis layanan surat ke format aktif dan persyaratan dokumen; warga mengisi kolom format serta memilih dokumen miliknya. Operator berizin maupun administrator dapat memeriksa permohonan, meminta kelengkapan, dan meneruskannya ke tahap tanda tangan. Tahap tersebut membuat draf bernomor otomatis; setelah surat diterbitkan, permohonan otomatis menjadi Siap Diambil. Verifikasi kontak/notifikasi email atau Telegram belum tersedia; submenu Pendapat dan Gawai ditandai `Segera`, bukan CRUD generik.
- Submenu Admin Web disusun mengikuti kelompok OpenSID: Artikel, Widget, Menu, Komentar, Galeri, Media Sosial, Slider, Teks Berjalan, Pengunjung, Pengaturan, dan Kategori. Tema berada di kelompok yang sama sebagai fitur NextSID; Sinergi Program ditampilkan nonaktif `Segera` sampai workflow-nya tersedia. Pengaturan Web dan Tema tidak lagi terselip di kelompok Analisis.
- Tema bawaan bernama `nextsid-ui` mencakup Tampilan Tabler modern untuk desktop, dock super-app pada mobile, mode terang/gelap, instalasi PWA, status offline, halaman fallback offline, manifest tenant, shortcut Artikel/Galeri, ikon aplikasi per desa, canonical URL, deskripsi SEO, Open Graph/Twitter image dari logo desa atau foto artikel, dan JSON-LD organisasi pemerintahan desa.
- Sumber tema default dikemas di `themes/nextsid-ui/`: `theme.json`, stylesheet portal, serta view Blade halaman depan, artikel, galeri, Lapak Warga, Layanan Mandiri, dan Kehadiran. Vite membangun stylesheet portal (`resources/css/public.css` + CSS tema aktif) terpisah dari dashboard/login admin (`resources/css/admin.css`); fondasi Tabler bersama berada di `resources/css/core.css`.
- View tema tepercaya dapat disediakan oleh developer di `themes/{slug}/views` atau `{tenantSlug}/themes/{slug}/views`; view tema tenant akan diprioritaskan, lalu tema inti, lalu view aplikasi. Paket tema ZIP dari dashboard tetap dibatasi pada aset aman dan hanya dapat memuat CSS yang dideklarasikan, bukan PHP, Blade, atau JavaScript yang dieksekusi.
- Modul dan widget bawaan tetap dikendalikan kode inti dan database tenant. Folder tenant `modules/` dan `widgets/` disediakan sebagai lokasi paket aset; pemasangan kode pihak ketiga belum diaktifkan sampai kontrak izin dan eksekusi aman tersedia.
- Admin Web sekarang menyediakan submenu Tema. Alurnya mirip OpenSID: filter Umum/Premium, kartu tema, lihat portal, pindai, unggah ZIP, aktifkan, ubah pengaturan, dan lindungi tema sistem/tema aktif dari penghapusan. Paket pihak ketiga harus menggunakan kontrak `nextsid-theme/v1` dan tidak dapat mengeksekusi PHP/Blade atau JavaScript sembarang.
- `nextsid-ui` menggunakan arah visual Lestari/Natai Baru: hero identitas desa, slider artikel/galeri, data agregat penduduk dan keluarga, akses cepat SuperApp, aparatur desa, artikel terbaru, galeri, serta kantor/kontak. Data hanya berasal dari database tenant dan modul yang benar-benar tersedia. Mode mobile memakai dock tetap, sedangkan desktop memakai kartu dan tata letak lebar modern.
- Header portal publik menampilkan logo dan nama identitas desa tenant, bukan merek NextSID, dan tetap sticky saat halaman digulir. Header menyediakan mode gelap/terang, pemilih 12 warna, dan Google Translate untuk Bahasa Indonesia, Inggris, dan Sunda. Footer menata peta kantor, identitas desa, dan peta wilayah dalam satu baris desktop serta urutan identitas–peta kantor–peta wilayah pada mobile.
- Hero publik mengikuti gaya Pusako: identitas/logogram desa di kiri, kecamatan dan kabupaten di bawah nama, serta media kanan bergaya rasio 16:9 dengan slider atau gambar statis tanpa crop. Mode mobile menempatkan identitas/logo di atas dan gambar 16:9 di bawahnya.
- Bagian layanan memakai grid SuperApp dua baris pada mobile dengan ikon kecil dan tombol `Semua` untuk membuka seluruh layanan. Daftar layanan dapat dipilih dan diatur melalui Pengaturan Admin Web per tenant; hanya route/bagian publik yang tersedia yang dibuat tautannya.
- Header publik memakai teks berjalan di atas navbar, warna bawaan biru yang berubah mengikuti pilihan 12 warna, tombol dark mode, ikon globe translate, dan burger mobile di ujung kanan. Ikon SuperApp memakai SVG non-komersial yang mengikuti warna aksen aktif.
- QR Code tersedia di `/admin/qrcode`: buat dan unduh PNG dari teks/tautan (maksimal 300 karakter), atur ukuran dan warna. Pembuatan dilakukan sepenuhnya di browser tanpa mengirim isi kode ke layanan eksternal. Pemindaian kamera dan sisipan logo belum tersedia.
- Optimasi Gambar tersedia khusus administrator di `/admin/optimasi-gambar`. Daftar dibatasi ke folder media desa NextSID dan dipaginasi; JPEG/PNG dengan sisi lebih dari 880 px dapat diubah sambil mempertahankan rasio. Gambar hanya ditimpa jika hasil lebih kecil, dengan salinan asli privat yang dapat dipulihkan. GIF/WebP, PNG animasi, gambar lebih dari 25 MB, atau resolusi di atas batas aman tidak diubah.
- Pemetaan: pengaturan jenis peta per desa (OpenStreetMap, OpenStreetMap H.O.T., Mapbox Streets, Mapbox Satellite, atau Mapbox Satellite-Street) dengan satu Mapbox public access token; lokasi kantor menjadi titik awal peta, serta batas desa dan pengelolaan Rencana, Titik, Garis, Jalur, Area, dan Poligon melalui gambar geometri pada peta.
- Data penduduk: pencarian, tambah, dan ubah; NIK divalidasi unik dan sesuai 16 digit.
- Impor/ekspor penduduk mengikuti nama lembar dan 44 judul kolom OpenSID Umum 2607.0.1. Impor mempertahankan kolom OpenSID yang belum memiliki isian khusus NextSID agar dapat diekspor kembali; impor tidak menghapus data dan membatalkan seluruh transaksi jika ada baris tidak valid. Nilai pada field yang hanya tersedia di OpenSID tetap perlu ditinjau sebelum ekspor NextSID digunakan untuk mengisi kembali database OpenSID.
- Data keluarga: pencatatan KK, alamat, wilayah RT, serta rincian anggota yang diurutkan mulai dari kepala keluarga. Dari rincian KK, operator dapat melihat NIK, nama, tanggal lahir, jenis kelamin, hubungan, dan status tiap anggota serta membuka data penduduk untuk diubah. Operator juga dapat menambahkan penduduk baru dengan nomor KK terisi otomatis atau mencari dan menautkan penduduk lepas yang belum memiliki keluarga maupun nomor KK; penautan menjaga satu kepala keluarga dan dicatat pada log penduduk. Koreksi tautan dapat mengeluarkan anggota non-kepala tanpa menghapus biodata; tindakan ini juga dicatat. Pemecahan KK belum tersedia.
- Data wilayah mengikuti alur bertingkat OpenSID: daftar Dusun, buka Dusun untuk mengelola RW, lalu buka RW untuk mengelola RT. Formulir RW/RT langsung terikat pada induknya; Dusun dapat berisi huruf dan angka, pencocokan Dusun saat impor tidak peka kapitalisasi, sedangkan nomor RW/RT harus 3–4 digit dan nol di depan dipertahankan. Penghapusan wilayah yang masih dipakai ditolak.
- Wilayah penduduk mengikuti pohon Dusun → RW → RT seperti OpenSID. Penduduk menyimpan tautan RT langsung; impor memetakan nama wilayah ke pohon tersebut, sedangkan ekspor memakai wilayah penduduk, lalu wilayah KK untuk data lama, dan teks wilayah lama hanya sebagai pilihan terakhir. Alamat KK tetap menjadi sumber utama alamat ekspor.
- Pengaitan keluarga pada formulir penduduk menggunakan nomor KK tanpa memuat seluruh daftar keluarga; nomor KK disinkronkan dan data penduduk lama yang belum ditautkan tetap dipertahankan.
- Layanan surat: administrator mengatur format surat keterangan dan Surat Dinas, pola nomor per format/tahun (token kode surat, nomor urut, kode desa, bulan Romawi, tahun), kolom isian, template HTML tersanitasi, serta pilihan logo identitas desa atau aset Garuda resmi yang diunggah desa. Surat dapat dibuat manual dari format atau dihasilkan sebagai draf dari permohonan warga; penerbitan dan pembatalan dicatat bersama admin serta waktu tindakan. Nomor surat manual tetap didukung untuk arsip/format lama.

Pengaturan peta tersedia di `/admin/pemetaan/pengaturan` pada domain desa. Token Mapbox disimpan terenkripsi di database desa, tetapi harus dikirim ke browser untuk meminta tile. Gunakan public access token (bukan secret token) dan batasi referrer/domain serta hak akses token pada dashboard Mapbox. Peta Mapbox memakai tile 512 px untuk layar berdensitas tinggi; resolusi dan kompresi citra tetap mengikuti layanan Mapbox. Tanpa token atau jika permintaan Mapbox gagal, peta beralih sementara ke OpenStreetMap. Lihat [Mapbox Styles API](https://docs.mapbox.com/api/maps/styles/) dan [Mapbox Raster Tiles API](https://docs.mapbox.com/api/maps/raster-tiles/).

Identitas desa dan berkasnya disimpan terpisah di database/penyimpanan tenant masing-masing. Domain, slug, dan nama database dikelola melalui konfigurasi tenant atau halaman Tenant/desa, bukan formulir identitas. Skema aplikasi ditambahkan melalui migrasi, sehingga pengembang dapat menerapkan perubahan tertunda dengan `php artisan villages:migrate`. Format contoh surat bukan pengesahan hukum dan bukan paket lengkap seluruh format OpenSID; desa tetap harus memeriksa template, penomoran, logo, pejabat, klasifikasi, dan tanda tangan terhadap tata naskah yang berlaku. Penandatanganan elektronik tersertifikasi, distribusi/unduh hasil untuk warga, notifikasi, dan verifikasi parity hukum menyeluruh belum tersedia.

## Status parity

README ini mencatat fitur yang tersedia saat ini, bukan klaim bahwa semua model dan alur kerja OpenSID sudah sama. Audit per menu/submenu—termasuk izin, validasi, impor/ekspor, data, laporan, dan perilaku publik—masih harus dilanjutkan. Lihat status yang sudah dan belum tersedia pada daftar fitur di atas; fitur yang belum memiliki workflow lengkap tetap ditandai `Segera`.

Perjalanan pengembangan publik dapat ditinjau melalui [riwayat commit NextSID](https://github.com/nextsid-development/NextSID/commits/main). Checkpoint kerja lokal dan konfigurasi/data tenant tidak dipublikasikan.

Untuk Apache, arahkan `DocumentRoot` ke folder `public` aplikasi dan aktifkan `AllowOverride All` agar `public/.htaccess` dapat mengarahkan request ke Laravel.

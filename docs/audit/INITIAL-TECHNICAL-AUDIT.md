# Audit Teknis Awal NextSID

- **Tanggal audit:** 1 Desember 2026
- **Status proyek:** pengembangan aktif; belum stabil dan belum memiliki rilis resmi
- **Jenis pekerjaan:** audit berbasis kode; tidak ada perubahan kode, migrasi database, push, atau rilis

Bagian 1–8 merekam keadaan saat audit awal dan tidak ditimpa oleh pekerjaan tindak lanjut. Status terbaru atas rekomendasi awal dicatat pada bagian 9.

## Ringkasan eksekutif

NextSID sudah memiliki aplikasi Laravel multi-tenant yang luas: autentikasi admin dan grup hak akses, administrasi penduduk/keluarga/wilayah, impor/ekspor, kehadiran, layanan mandiri, alur permohonan surat, portal publik, PWA, tema bawaan, dan sejumlah pengaturan desa. Banyak workflow memiliki feature test yang lulus.

Namun kondisi ini **belum cukup untuk menyebut aplikasi stabil atau siap produksi**. Baseline penuh menghasilkan **166 tes lulus dan 10 gagal dari 176 tes**. Dua kegagalan menyentuh koneksi ke database tenant MySQL yang tidak tersedia; delapan lainnya adalah assertion yang tidak cocok dengan keluaran saat ini dan perlu ditriase. Tidak ada pipeline CI. Pengujian isolasi tenant lintas database masih terbatas, status migrasi database tiap tenant tidak diperiksa, dan proses backup belum disertai restore yang teruji.

Risiko paling penting untuk ditangani sebelum uji publik yang lebih luas adalah pengamanan installer pertama, pembuktian isolasi tenant pada jalur data sensitif, pengembalian seluruh suite ke kondisi hijau yang dapat diulang, serta penguatan konfigurasi sesi dan pengelolaan backup.

## 1. Cakupan dan batas audit

- Implementasi diperiksa pada folder sumber lokal yang **tidak memiliki metadata Git**.
- Sebagai acuan status publik, clone lokal repositori berada pada branch `main`, bersih menurut Git lokal, commit `d85e600ded6e968d76fa9f3a10070c669d1d499b` (`Update`, 1 Desember 2026). Berkas README, route, middleware tenant, seeder demo, dan manifest Composer yang dibandingkan sama dengan folder sumber.
- Ref `origin/main` yang terlihat adalah ref lokal terakhir; audit ini tidak melakukan fetch atau memverifikasi perubahan remote setelah ref tersebut.
- Audit repositori wiki terpisah tidak termasuk cakupan.
- Tidak membuka `.env`, membaca kredensial lokal, mengakses data penduduk/database tenant, menjalankan migrasi, atau menguji operasi tulis pada situs publik.
- Pemeriksaan pola secret dilakukan hanya pada teks terlacak di clone publik dan hanya mencakup pola umum. Hasilnya bukan sertifikasi bebas secret.
- Peninjauan keamanan bersifat pembacaan kode dan konfigurasi, bukan penetration test atau penilaian kepatuhan hukum.

## 2. Inventaris aktual

| Area | Bukti kondisi |
|---|---|
| Runtime | PHP CLI 8.4.27; Laravel Framework 13.44.1 |
| Dependensi PHP | `composer.json` mensyaratkan PHP `^8.4`, Laravel `^13.0`, GD, OpenSpout, dan Symfony HTML Sanitizer; `composer.lock` tersedia |
| Frontend | Node 22.23.4, npm 10.9.9, Vite 7.3.8 pada lingkungan audit; `package-lock.json` tersedia |
| Source | 53 controller, 9 middleware, 47 model, 17 service, 55 migration, 31 berkas tema, 101 view, 37 berkas tes |
| Routes | 923 route terdaftar: 840 route administratif termasuk alias slug; halaman admin memakai middleware autentikasi, route operasional umumnya menambah pemeriksaan modul dan grup izin |
| Database | Konfigurasi tenant mengalihkan koneksi MySQL berdasarkan domain/slug. Tes umum mengatur SQLite in-memory; sebagian tes tenant memaksa MySQL |
| Installer | Route `/install` dan wizard tersedia. Wizard memeriksa PHP, GD/WebP, PDO MySQL, izin tulis, storage link, dan manifest frontend |
| Build | `vendor/`, `node_modules/`, dan `public/build/manifest.json` tersedia pada mesin audit. Build Vite berhasil ke direktori sementara |
| CI/CD | Tidak ditemukan `.github/workflows`; tidak ada pemeriksaan CI yang otomatis dijalankan pada perubahan |
| Dokumentasi | `README.md`, `HowToInstall.md`, `About.md`, `CONTRIBUTING.md`, `CHANGELOG.md`, `LICENSE`, dan `THIRD-PARTY-NOTICES.md` tersedia. `docs/audit/` saat ini hanya berisi laporan ini; `SECURITY.md`, tata kelola, roadmap, dan panduan support belum tersedia |
| Lisensi | README dan `LICENSE` menyatakan MIT; pemberitahuan dependensi pihak ketiga tersedia |

`README.md` sendiri menyatakan bahwa proyek belum dirilis, belum stabil, dan audit parity workflow masih berjalan. Karena itu tidak ada fitur yang diklasifikasikan sebagai `STABLE_CANDIDATE`.

## 3. Peta fitur berdasarkan kode dan pengujian

Status tes di bawah hanya berlaku pada workflow yang disebut, bukan jaminan keamanan atau kesiapan produksi secara keseluruhan.

| Domain | Status | Bukti dan batasan |
|---|---|---|
| Autentikasi admin, sesi login/logout, akun operator dan grup izin | `TESTED` | `AdminAuthenticationTest` dan `AdminUserManagementTest` lulus pada baseline ini; login melakukan rate limit, CAPTCHA sesi, regenerasi sesi, dan logout menginvalidasi sesi |
| Kependudukan, keluarga, wilayah, rekap dan impor/ekspor spreadsheet | `TESTED` | Cakupan feature test terkait lulus; `ResidentSpreadsheetTest` menguji header OpenSID, pemetaan wilayah dan rollback saat baris tidak valid |
| Layanan mandiri, dokumen privat, pesan dan permohonan surat | `TESTED` | `ResidentServiceTest` lulus, termasuk penolakan akses dokumen/pesan akun lain dalam tenant dan penyimpanan di disk privat |
| Kehadiran dan pembatasan jaringan/jadwal | `TESTED` | `AttendanceTest` lulus untuk alur check-in/out, IP tepercaya, jadwal dan pengaturan admin |
| Peta, identitas desa, modul bawaan, PWA dan gambar WebP | `TESTED` | Tes terkait lulus pada run penuh; ada tes bahwa endpoint gambar menolak jalur milik tenant lain |
| Provisioning tenant / installer | `IMPLEMENTED_UNVERIFIED` | Route, validasi dan `TenantProvisioner` tersedia; tes guard/validasi tertentu lulus. Belum diverifikasi melalui instalasi bersih pada matrix MySQL/MariaDB dan hosting |
| Resolusi tenant, database per desa, cookie dan cache | `IMPLEMENTED_UNVERIFIED` | `ResolveVillageContext` memilih konfigurasi domain/slug; tes host/domain yang memaksa MySQL gagal karena database fixture tidak tersedia. Belum ada suite lintas-tenant yang membuktikan pembacaan, perubahan, ekspor, file, cache, session, dan queue secara menyeluruh |
| Website, artikel, slider, widget dan metadata artikel | `IMPLEMENTED_UNVERIFIED` | Implementasi luas tersedia, tetapi baseline mempunyai assertion gagal pada pagination, widget aparatur, dan ekspektasi URL gambar/OG yang masih perlu ditriase |
| Tema bawaan dan paket tema berbasis aset aman | `IMPLEMENTED_UNVERIFIED` | Upload ZIP dan manifest `nextsid-theme/v1` tersedia; tes tema lulus. Belum ada uji paket adversarial/ukuran ekstrem atau kebijakan kompatibilitas yang lengkap |
| Eksekusi modul/widget pihak ketiga | `SCAFFOLDED` | Folder/struktur ekstensi dan pengaturan modul tersedia, tetapi README menyebut pemasangan kode pihak ketiga belum diaktifkan. Tidak ditemukan kontrak runtime modul/widget yang dapat dianggap siap |
| Backup database | `IMPLEMENTED_UNVERIFIED` | Endpoint admin `database/cadangan` menjalankan `mysqldump`; tidak ditemukan tes endpoint atau proses restore yang berhasil |
| API publik berversi dan migrasi data otomatis dari aplikasi lain | `NOT_STARTED` | Tidak ada `routes/api.php`; impor spreadsheet penduduk tersedia, tetapi bukan pengganti framework migrasi data dengan pratinjau dan laporan menyeluruh |
| Audit log aktivitas terpadu | `IN_PROGRESS` | Ada `PopulationLog` dan log status workflow tertentu; belum ditemukan satu mekanisme audit terpadu untuk seluruh perubahan data, akses dokumen, ekspor, hak akses, dan administrasi |

Modul finansial, pelayanan, dan tata kelola yang belum memiliki workflow lengkap ditandai “Segera” dalam UI/README. Keberadaan route generik atau tabel tidak diperlakukan sebagai bukti fitur selesai.

## 4. Temuan dan rekomendasi

Tingkat risiko berikut menunjukkan prioritas audit awal, bukan penilaian bahwa setiap temuan sudah dieksploitasi.

### A-01 — Installer awal dapat diakses sebelum tenant pertama dibuat

- **Risiko:** Tinggi
- **Lokasi:** `routes/installer.php`, `app/Http/Controllers/InstallerController.php`, `app/Services/TenantProvisioner.php`
- **Bukti:** Route GET/POST `/install` tidak memiliki middleware autentikasi atau throttle. Wizard tersedia ketika registry belum berisi tenant. Token bertanda tangan dibuat dan ditampilkan kepada pengunjung halaman; token tersebut membatasi permintaan tanpa token, tetapi bukan identitas operator.
- **Dampak:** Pada deployment baru yang dapat dijangkau publik, pihak lain dapat berlomba menginisialisasi instalasi sebelum operator. Efek akhirnya bergantung pada konfigurasi akses database dan jaringan deployment.
- **Rekomendasi:** Sebelum installer diaktifkan pada host publik, sediakan pengaman setup di luar form umum—misalnya secret bootstrap sekali pakai yang disediakan operator atau pembatasan jaringan—ditambah rate limit, masa aktif/penonaktifan installer yang jelas, dan tes keamanan untuk alur instalasi bersih.
- **Ketergantungan:** Keputusan produk terkait kemudahan instalasi web tanpa terminal.
- **Persetujuan:** Ya, desain pengamanan memengaruhi workflow installer dan harus disepakati sebelum perubahan.

### A-02 — Isolasi lintas tenant belum dibuktikan memadai

- **Risiko:** Tinggi (kesenjangan verifikasi untuk data pribadi)
- **Lokasi:** `app/Http/Middleware/ResolveVillageContext.php`, `app/Support/VillageRegistry.php`, middleware izin admin, controller unduh dokumen, serta `tests/Feature`
- **Bukti:** Koneksi MySQL dipilih pada request berdasarkan tenant; cookie sesi dan prefix cache juga diubah. Ada tes khusus endpoint gambar lintas tenant dan dokumen antar akun. Namun tes pemilihan domain/database memaksa MySQL sungguhan dan gagal karena database `nextsid_desa_contoh`/`nextsid_desa_kedua` tidak tersedia. Belum ditemukan suite A/B komprehensif untuk query, operasi tulis, ekspor, file, queue, cache dan sesi.
- **Dampak:** Klaim bahwa semua jalur data selalu tenant-scoped belum dapat dibuktikan oleh tes yang dapat dijalankan secara mandiri.
- **Rekomendasi:** Tambahkan fixture database tenant terisolasi yang aman untuk CI; uji permintaan tenant A tidak dapat membaca/mengubah/menghapus/mengekspor atau mengunduh data tenant B, termasuk jalur slug, file privat, cache dan job.
- **Ketergantungan:** Strategi testing tenant dan dukungan database yang ditetapkan.
- **Persetujuan:** Tidak untuk menulis tes kecil; perubahan arsitektur isolasi perlu persetujuan terpisah.

### A-03 — Baseline tes penuh gagal dan belum deterministik lintas mesin

- **Risiko:** Tinggi
- **Lokasi:** `phpunit.xml`, `tests/Feature/ExampleTest.php`, tes website/slider/widget
- **Bukti:** `php artisan test --no-coverage`: **10 gagal, 166 lulus, 4.784 assertion, 66,61 detik**. Dua kegagalan tenant mencoba koneksi MySQL lokal ke database fixture yang tidak ada. Delapan lainnya: satu tes pagination mengharapkan artikel ketiga tidak tampil; beberapa tes masih mengharapkan URL `/storage/...` lama ketika tampilan memakai alur WebP; tes widget aparatur mengharapkan nama jabatan yang tidak ditemukan; tes homepage mengharapkan nama database tampil.
- **Dampak:** Perubahan baru tidak memiliki sinyal regresi yang andal; beberapa assertion bisa sudah usang, tetapi kegagalan pagination/widget bisa juga menunjukkan perilaku yang memang perlu diperbaiki.
- **Rekomendasi:** Triase setiap kegagalan terhadap perilaku produk yang dimaksud. Perbaiki test fixture tenant agar tidak membutuhkan database developer; sesuaikan ekspektasi gambar hanya jika URL WebP adalah kontrak yang dikehendaki; tetapkan apakah nama database semestinya pernah ditampilkan pada halaman publik.
- **Ketergantungan:** Keputusan kontrak URL media dan konfigurasi fitur artikel/widget.
- **Persetujuan:** Ya untuk perubahan perilaku/kontrak; pembenahan test fixture dapat dilakukan setelah disepakati.

### A-04 — Cookie sesi produksi belum dipaksa memakai flag Secure

- **Risiko:** Sedang
- **Lokasi:** `config/session.php`, `.env.example`, `app/Services/TenantProvisioner.php`
- **Bukti:** Konfigurasi sesi mengambil `SESSION_SECURE_COOKIE` tanpa nilai default yang memaksa Secure. `.env.example` tidak mengaturnya. Installer menetapkan `APP_ENV=production` dan `APP_DEBUG=false`, tetapi tidak menetapkan flag cookie Secure.
- **Dampak:** Jika deployment menerima HTTP atau proxy tidak menerapkan HTTPS dengan konsisten, cookie sesi berpotensi dikirim tanpa atribut Secure.
- **Rekomendasi:** Tetapkan perilaku cookie aman untuk deployment HTTPS, dokumentasikan proxy/TLS yang didukung, dan uji header cookie melalui HTTP serta HTTPS lokal/proxy. Validasi perilaku Laravel 13 sebelum mengubah default agar pengembangan lokal tidak rusak.
- **Ketergantungan:** Dukungan hosting dan terminasi TLS.
- **Persetujuan:** Perubahan default konfigurasi lintas deployment perlu ditinjau sebelum diterapkan.

### A-05 — Backup menempatkan password database sebagai argumen proses

- **Risiko:** Sedang
- **Lokasi:** `app/Http/Controllers/Admin/VillageDatabaseController.php`
- **Bukti:** Argumen `mysqldump` dibangun sebagai array (menghindari shell interpolation), tetapi password dikirim sebagai `--password=...`. Stderr proses juga dapat disertakan dalam respons error.
- **Dampak:** Password dapat terlihat pada daftar proses/diagnostik OS selama proses berjalan; detail error internal dapat ditampilkan ke admin.
- **Rekomendasi:** Gunakan mekanisme credential sementara yang permission-nya dibatasi atau mekanisme aman sesuai platform; bersihkan berkas sementara secara terjamin; catat rincian diagnostik di log privat dan tampilkan pesan umum ke UI.
- **Ketergantungan:** Kompatibilitas mysqldump Windows/Linux dan hosting.
- **Persetujuan:** Ya, perubahan backup menyentuh penanganan credential dan perilaku operasional.

### A-06 — Pengunggahan ZIP tema belum membatasi ukuran hasil ekstraksi

- **Risiko:** Sedang
- **Lokasi:** `app/Http/Controllers/Admin/WebThemeController.php`
- **Bukti:** ZIP dibatasi hingga 50 MB dan ekstensi anggota file dibatasi, tetapi kode membaca entry dengan `getFromIndex()` dan tidak tampak membatasi jumlah entry atau total ukuran hasil ekstraksi. Direktori tema dengan slug yang sama dihapus sebelum seluruh paket selesai diverifikasi.
- **Dampak:** Paket ZIP yang sangat besar setelah didekompresi dapat menghabiskan memori/storage; unggahan gagal dapat mengganggu paket tema tenant yang ada.
- **Rekomendasi:** Validasi jumlah entry, ukuran kompresi dan total ukuran tak terkompresi; lakukan ekstraksi ke direktori staging baru dan ganti secara atomik hanya setelah seluruh paket lolos validasi.
- **Ketergantungan:** Batas paket tema yang ingin didukung.
- **Persetujuan:** Ya, karena mengubah alur instalasi dan penggantian tema.

### A-07 — Tidak ada pipeline CI; setup Composer menjalankan migrasi paksa

- **Risiko:** Sedang
- **Lokasi:** `.github/workflows` (tidak ada), `composer.json`
- **Bukti:** Tidak ditemukan workflow GitHub Actions. Script Composer `setup` menjalankan `php artisan migrate --force`; database aktif ditentukan oleh konfigurasi lokal saat perintah berjalan.
- **Dampak:** Kualitas perubahan tidak otomatis diverifikasi dan perintah setup dapat menyentuh database yang salah bila konfigurasi pengembang masih mengarah ke database berisi data.
- **Rekomendasi:** Tambahkan CI terkunci versi yang menjalankan validasi Composer, tes terhadap database uji, pemeriksaan kode, dan build. Pisahkan setup pengembang dari migrasi database; buat migrasi memerlukan konfigurasi yang jelas dan database uji kosong.
- **Ketergantungan:** Pilihan matrix PHP/MySQL/MariaDB dan biaya runner.
- **Persetujuan:** CI memerlukan persetujuan kebijakan repo; perubahan setup database perlu persetujuan maintainer.

### A-08 — Audit log, backup/restore dan retensi belum lengkap

- **Risiko:** Sedang
- **Lokasi:** model log domain, `VillageDatabaseController`, dokumentasi operasional
- **Bukti:** Ada log kependudukan dan log status permohonan tertentu, tetapi tidak ditemukan audit trail terpadu. Endpoint backup tersedia, namun tidak ditemukan proses restore teruji atau kebijakan retensi/enkripsi yang terdokumentasi.
- **Dampak:** Investigasi perubahan data sensitif dan pemulihan setelah kegagalan belum dapat dijamin.
- **Rekomendasi:** Tentukan event wajib dan retensi log tanpa merekam data berlebihan; dokumentasikan backup database dan file privat; buat prosedur restore terisolasi dan buktikan pemulihan tenant uji sebelum menyebut backup andal.
- **Ketergantungan:** Kebijakan privasi dan kapasitas infrastruktur.
- **Persetujuan:** Ya, terutama kebijakan retensi dan perubahan proses backup.

## 5. Kondisi database dan integritas

- Terdapat 55 migration file yang membentuk dan mengembangkan skema tenant; berkas skema tidak membuktikan bahwa setiap database tenant telah menjalankan seluruh migrasi.
- Tes memakai SQLite in-memory untuk banyak workflow. Tes tersebut berguna untuk aturan aplikasi, tetapi tidak menggantikan validasi kompatibilitas MySQL/MariaDB, indeks, transaksi, locking, dan perilaku migrasi pada database yang didukung.
- Audit ini **tidak** menjalankan `migrate`, `migrate:status`, backup, restore, atau query ke database demo/desa. Status migrasi tiap database dengan demikian `IMPLEMENTED_UNVERIFIED`.
- Perubahan skema di masa mendatang sebaiknya diuji pada database kosong dan database yang sudah berisi migrasi sebelumnya; hindari mengedit migrasi lama yang mungkin sudah dipakai instalasi.

## 6. Baseline pemeriksaan yang benar-benar dijalankan

| Pemeriksaan | Hasil |
|---|---|
| `php artisan test --no-coverage` | **Gagal:** 10 failed, 166 passed, 4.784 assertions; rincian A-03 |
| `php -l` pada direktori first-party `app`, `bootstrap`, `config`, `database`, `routes`, `tests` | **Lulus:** 248 file PHP |
| `composer validate --no-check-publish` | **Lulus:** `composer.json` valid |
| `composer audit --locked` | **Lulus:** tidak ada advisori kerentanan yang dilaporkan |
| `npm audit --audit-level=low` | **Lulus:** 0 vulnerabilities |
| `npm run build -- --outDir <direktori-temporer>` | **Lulus:** manifest dan aset berhasil dibangun; direktori output temporer dibersihkan. Build pertama gagal hanya karena Node belum ada di PATH proses, lalu berhasil setelah PATH ditambahkan sementara |
| `php artisan route:list --except-vendor --json` | **Lulus:** 923 route terdaftar; 4 route tanpa autentikasi adalah halaman login admin |
| Pemeriksaan status migrasi/database nyata | **Tidak dijalankan** untuk menghindari koneksi atau perubahan terhadap database lokal/tenant |
| CI, static analyzer, restore drill, uji aksesibilitas/performa | **Tidak tersedia atau tidak dijalankan** |

`composer audit` dan `npm audit` hanya mencerminkan advisori yang tersedia pada waktu audit; keduanya bukan jaminan bebas kerentanan.

## 7. Dokumentasi dan fitur yang belum selesai

Dokumentasi instalasi menjelaskan Laragon, Cloudflare Tunnel, cPanel, serta batasan bahwa source ZIP belum menjadi paket siap unggah. README juga secara eksplisit menandai sejumlah workflow sebagai belum tersedia dan mengakui audit parity OpenSID belum selesai.

Prioritas dokumentasi yang masih terbuka:

1. `SECURITY.md` tidak tersedia saat audit awal; dokumen pelaporan kerentanan kini ditambahkan pada tindak lanjut (bagian 9).
2. Dokumen arsitektur tenant aktual: resolusi host/slug, koneksi DB, session/cache, storage, dan queue.
3. Runbook backup dan restore dengan hasil pengujian restore.
4. Status fitur berbasis bukti per workflow: `NOT_STARTED`, `SCAFFOLDED`, `IN_PROGRESS`, `IMPLEMENTED_UNVERIFIED`, `TESTED`.
5. Persyaratan konfigurasi produksi: HTTPS/proxy, secure cookie, debug, hak database minimum, izin storage, dan pemisahan data.
6. Kontrak tema/modul/widget dan batas kompatibilitas; runtime modul pihak ketiga tetap dinyatakan belum tersedia.

## 8. Urutan rekomendasi

### P0 — Sebelum demo publik/tenant uji yang lebih luas

1. Sepakati dan terapkan perlindungan installer pertama terhadap klaim instalasi yang tidak sah.
2. Buat tes tenant A/B yang independen dari database developer dan mencakup data penduduk, ekspor, dokumen privat, cache/session, serta jalur slug.
3. Triase sepuluh kegagalan suite; jangan mengubah assertion sebelum menentukan kontrak produk yang benar.

### P1 — Fondasi rilis alpha nanti

1. Tambahkan CI dan tes database MySQL/MariaDB untuk migrasi serta jalur tenant kritis.
2. Tegaskan cookie HTTPS produksi dan dokumentasikan konfigurasi proxy/SSL.
3. Amankan pemanggilan `mysqldump`; rancang backup file privat dan uji restore.
4. Tambahkan `SECURITY.md` serta runbook insiden dan restore.

### P2 — Pemeliharaan dan privasi

1. Tambahkan audit log lintas domain dan kebijakan retensi.
2. Perkuat validasi ZIP tema terhadap ukuran ekstraksi dan operasi staging atomik.
3. Dokumentasikan arsitektur, skema utama, serta batasan tiap workflow.
4. Audit indeks, foreign key dan integritas data berdasarkan query serta workflow nyata.

### P3 — Ekosistem dan penggunaan yang lebih luas

1. Tetapkan kontrak extension hanya setelah batas izin dan kompatibilitas siap.
2. Tambahkan uji aksesibilitas, performa perangkat/jaringan terbatas, dan deployment di beberapa hosting.
3. Kembangkan migrasi data, API publik, dan proses release setelah kriteria stabilitas disetujui.

Pada saat audit awal, rekomendasi di atas belum diterapkan. Tindak lanjut setelah persetujuan maintainer tercatat di bawah; temuan yang belum diverifikasi tetap terbuka.

## 9. Catatan tindak lanjut

Pekerjaan ini dilakukan setelah audit awal atas permintaan maintainer. Tidak ada rilis, push, migrasi tenant, atau perubahan pada database demo/desa.

| Rekomendasi | Status tindak lanjut dan bukti |
|---|---|
| A-01 — Perlindungan installer | **Diterapkan.** Installer meminta `NEXTSID_INSTALLER_KEY` dengan panjang minimal 32 karakter, membandingkan kunci dengan `hash_equals`, mengecualikan nilainya dari data form lama, dan membatasi route hingga 10 permintaan per menit. Installer tertutup setelah tenant terdaftar. Panduan `README.md` dan `HowToInstall.md` diperbarui. Belum diuji pada deployment hosting eksternal. |
| A-02 — Isolasi tenant | **Tes mandiri ditambahkan, cakupan masih parsial.** `ResolveVillageContextTest` memakai dua berkas SQLite terpisah untuk menguji pemilihan database lewat domain dan slug tanpa MySQL lokal. Ini belum membuktikan isolasi seluruh operasi tulis, ekspor, file, cache, sesi, queue, atau setiap tenant workflow. |
| A-03 — Baseline tes | **Baseline hijau pada mesin pengembangan.** Kegagalan ekspektasi yang sudah usang ditriase; konfigurasi `articles_per_page` kini digunakan sebagai default daftar artikel. Run penuh terbaru: **181 tes lulus, 4.939 assertion**. Ini belum menggantikan tes MySQL/MariaDB penuh atau validasi lintas-host. |
| A-04 — Cookie Secure | **Diterapkan.** Cookie sesi Secure mengikuti default environment produksi; installer memilih nilainya berdasarkan skema `APP_URL`, sementara `.env.example` mempertahankan konfigurasi pengembangan lokal. Perilaku di belakang beragam reverse proxy belum diverifikasi. |
| A-05 — Password backup | **Penguatan diterapkan; operasi belum diverifikasi.** Password dipindahkan dari argumen proses ke option file sementara di `storage/app/private`; error untuk pengguna dibuat umum, detail masuk log aplikasi, dan berkas sementara dibersihkan. Izin POSIX diatur ketat; di Windows, keamanan mengandalkan ACL direktori privat yang diwarisi. Backup belum diuji terhadap server MySQL dan belum dilakukan restore drill. |
| A-06 — Arsip tema | **Batasan dan staging diterapkan.** Upload tetap dibatasi 50 MB; ZIP dibatasi hingga 1.000 entri, 10 MB per entri, 100 MB total hasil ekstraksi, dan 1 MB untuk manifest. Nama/path/duplikasi entry diverifikasi, aset diekstrak ke staging dan tema lama dipindahkan hanya setelah paket tervalidasi. Tes feature mencakup penggantian paket dan ZIP dengan entry terkompresi yang melampaui batas. |
| A-07 — CI dan setup | **Diterapkan dan terverifikasi di GitHub Actions.** `.github/workflows/quality.yml` berhasil menjalankan validasi Composer, migrasi MySQL ephemeral, audit dependensi PHP/npm, build frontend, dan suite tes pada [run 3](https://github.com/nextsid-development/NextSID/actions/runs/46655923525). Dua run awal mengungkap dependensi test yang hilang (`APP_KEY` dan Vite manifest); keduanya diperbaiki sebelum run sukses. Script Composer `setup` tidak lagi menjalankan migrasi paksa. Tes CI mayoritas menggunakan SQLite; migrasi MySQL yang diuji hanya menyentuh database ephemeral CI, bukan tenant lokal. |
| A-08 — Backup/restore dan privasi | **Parsial.** `SECURITY.md` ditambahkan dan README menautkannya. Audit log terpadu, kebijakan retensi, enkripsi backup, serta restore drill tetap belum tersedia. |

Pemeriksaan setelah tindak lanjut:

- `php artisan test --no-coverage`: **181 passed, 4.939 assertions**.
- `vendor/bin/pint --test` untuk seluruh berkas PHP yang diubah: **lulus**.
- `composer validate --no-check-publish`: **lulus**.
- `php -l app/Http/Controllers/Admin/VillageDatabaseController.php`: **lulus**.
- GitHub Actions pada commit `5334631`: **seluruh job lulus**, termasuk validasi YAML oleh GitHub, Composer, migrasi MySQL ephemeral, audit dependensi PHP/npm, build frontend, dan suite tes.

Status di atas tidak menyatakan NextSID stabil atau siap produksi. Restore backup, kompatibilitas hosting, pengujian tenant yang lebih luas, audit log, dan laporan ZIP adversarial tambahan tetap menjadi pekerjaan terbuka.

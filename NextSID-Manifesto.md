# Manifesto NextSID

NextSID dimulai pada **1 Desember 2026** dan saat ini masih dalam pengembangan terbuka. Belum ada versi rilis.

## Mengapa saya memulai NextSID

Saya memulai NextSID karena ingin desa memiliki perangkat administrasi dan layanan digital yang dapat dipakai bersama, diperbaiki bersama, serta dipertahankan dalam jangka panjang. Pengalaman saya menggunakan OpenSID Umum menimbulkan kekhawatiran tentang keberlanjutan jalur gratis, kecepatan pembaruan, dan ketersediaan sejumlah modul yang dibutuhkan desa. Perbedaan antara kebutuhan di lapangan dan pilihan produk yang tersedia membuat saya ingin mencoba membangun alternatif yang lebih terbuka dan mudah dikembangkan.

Ini adalah penjelasan motivasi dan pandangan saya sebagai pengembang awal, bukan tuduhan tentang niat, etika, atau kontribusi individu maupun organisasi. OpenSID dibangun oleh banyak orang; kerja para kontributor, penguji, pelapor bug, dan komunitasnya patut dihargai. Sebelum NextSID merujuk, mengintegrasikan, atau mendistribusikan kode dan aset dari proyek lain, lisensi serta atribusi yang berlaku harus dipatuhi.

## Prinsip yang ingin saya jaga

### 1. Core tetap gratis

Fungsi inti NextSID ditujukan untuk tetap gratis digunakan oleh desa—tanpa biaya tahunan, aktivasi berbayar, atau penguncian fitur dasar. Keberlanjutan proyek perlu dicari melalui kontribusi, dukungan sukarela, layanan, sponsor yang transparan, dan bentuk dukungan lain yang tidak menghilangkan hak desa menggunakan core.

### 2. Pengembangan terbuka dan bertanggung jawab

Source code, roadmap, status fitur, perubahan skema, dan batasan keamanan sebaiknya dapat ditinjau komunitas. Kontribusi perlu mendapat pengakuan yang layak. Keputusan teknis dan prioritas harus dapat dijelaskan, diuji, dan dikoreksi secara terbuka.

### 3. Workflow desa menjadi ukuran keberhasilan

Modernisasi tidak cukup hanya mengganti teknologi atau memperindah tampilan. Pengguna harus tetap memahami menu, urutan kerja, istilah, validasi, dan makna data yang sudah dikenal dari OpenSID Umum. Setiap modul harus dibandingkan dan diuji terhadap workflow rujukan; jika belum selesai, tandai sebagai belum tersedia, bukan seolah-olah sudah setara.

### 4. Data desa adalah amanah

Data penduduk, NIK, KK, pelayanan, keuangan, dan dokumen desa bersifat sensitif. Setiap tenant harus memiliki database dan aset yang terisolasi. Hak akses harus mengikuti tugas, pengungkapan informasi harus dibatasi, dan backup/pemindahan data harus dilakukan dengan persetujuan serta kontrol yang layak.

### 5. Satu instalasi dapat melayani banyak desa

NextSID dirancang agar satu penyelenggara dapat mengelola beberapa desa dengan domain dan database terpisah. Multi-tenant tidak boleh menjadi alasan untuk mencampur data atau membuat satu desa bergantung pada konfigurasi desa lain. Instalasi dan pendaftaran tenant harus dapat dilakukan melalui antarmuka web yang aman dan mudah dimengerti operator.

### 6. Core dan ekosistem berbayar dapat berdampingan

Core tetap gratis. Pengembang independen dapat menawarkan tema, modul, widget, integrasi, dukungan, atau layanan berbayar yang mereka bangun sendiri, selama tidak mengunci core, menjelaskan lisensi dan biaya secara terbuka, menghormati hak cipta, serta mengikuti kontrak keamanan dan kompatibilitas NextSID.

## Janji pengembangan

- Tidak menyatakan NextSID telah memiliki parity penuh sebelum audit per workflow selesai.
- Tidak mengaktifkan menu placeholder sebagai fitur nyata.
- Tidak mengeksekusi kode PHP/Blade/JavaScript dari paket pihak ketiga tanpa model kepercayaan dan keamanan yang layak.
- Tidak memasukkan kredensial atau data tenant ke source publik.
- Membuat dokumentasi pemasangan, konfigurasi, dan kontribusi yang ramah bagi pengguna nonteknis.
- Menjaga checkpoint perubahan terbaru di bagian atas tanpa menghapus catatan sebelumnya.
- Menghormati karya komunitas yang menjadi inspirasi dan mengikuti lisensi serta atribusi yang berlaku.

## Tujuan jangka panjang

Saya berharap NextSID dapat menjadi perangkat lunak desa yang gratis, modern, mudah dipasang, dapat dijalankan oleh banyak tenant pada satu instalasi, dan terus berkembang bersama komunitas. Fitur premium—jika kelak ada—berarti nilai tambah yang tetap gratis pada core dan layanan inti, bukan alasan untuk menarik kembali kemampuan dasar yang telah menjadi bagian core.

Manifesto ini adalah arah dan komitmen pengembangan, bukan pernyataan bahwa seluruh tujuan tersebut sudah tercapai. Kematangan produk akan dibuktikan melalui workflow yang selesai, keamanan, dokumentasi, pengujian, pengalaman desa pengguna, dan tata kelola komunitas yang terbuka.

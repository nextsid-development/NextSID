<?php

return [
    [
        'label' => 'Info Desa',
        'items' => [
            ['label' => 'Identitas Desa', 'path' => 'identitas-desa', 'admin_only' => true],
            ['label' => 'Pemerintah Desa', 'path' => 'pemerintahan-desa'],
            ['label' => 'Wilayah Administratif', 'path' => 'wilayah'],
            ['label' => 'Status Desa', 'path' => 'status-desa'],
            ['label' => 'Lembaga desa', 'path' => 'lembaga-desa'],
            ['label' => 'Kategori lembaga', 'path' => 'kategori-lembaga'],
        ],
    ],
    [
        'label' => 'Kependudukan',
        'items' => [
            ['label' => 'Data penduduk', 'path' => 'penduduk'],
            ['label' => 'Data keluarga dan rumah tangga', 'path' => 'keluarga'],
            ['label' => 'Kelompok', 'path' => 'kelompok'],
            ['label' => 'Data suplemen', 'path' => 'data-suplemen'],
            ['label' => 'Calon pemilih', 'path' => 'calon-pemilih'],
            ['label' => 'Log penduduk', 'path' => 'log-penduduk'],
            ['label' => 'Kategori kelompok', 'path' => 'kategori-kelompok'],
            ['label' => 'Statistik kependudukan', 'path' => 'statistik-kependudukan'],
        ],
    ],
    [
        'label' => 'Kesehatan',
        'items' => [
            ['label' => 'Stunting', 'path' => 'stunting'],
            ['label' => 'Vaksin', 'path' => 'vaksin'],
            ['label' => 'Pendataan', 'path' => 'pendataan-kesehatan'],
            ['label' => 'Pemantauan', 'path' => 'pemantauan-kesehatan'],
        ],
    ],
    [
        'label' => 'Kehadiran',
        'items' => [
            ['label' => 'Rekap kehadiran', 'path' => 'kehadiran'],
            ['label' => 'Jadwal, hari libur, dan jaringan', 'path' => 'jam-kerja'],
            ['label' => 'Pengaduan', 'path' => 'pengaduan-kehadiran'],
            ['label' => 'Alasan keluar', 'path' => 'alasan-keluar'],
        ],
    ],
    [
        'label' => 'Layanan Surat',
        'items' => [
            ['label' => 'Pengaturan surat', 'path' => 'pengaturan-surat', 'admin_only' => true],
            ['label' => 'Cetak surat', 'path' => 'surat/create'],
            ['label' => 'Arsip layanan', 'path' => 'surat'],
            ['label' => 'Klasifikasi surat', 'path' => 'klasifikasi-surat'],
            ['label' => 'Jenis layanan dan persyaratan', 'path' => 'jenis-layanan-surat', 'admin_only' => true],
            ['label' => 'Permohonan surat', 'path' => 'permohonan-surat'],
        ],
    ],
    [
        'label' => 'Sekretariat',
        'items' => [
            ['label' => 'Informasi publik', 'path' => 'informasi-publik'],
            ['label' => 'Surat masuk', 'path' => 'surat-masuk'],
            ['label' => 'Surat keluar', 'path' => 'surat-keluar'],
            ['label' => 'Inventaris', 'path' => 'inventaris'],
            ['label' => 'Produk hukum', 'path' => 'produk-hukum'],
        ],
    ],
    [
        'label' => 'Buku Administrasi Desa',
        'items' => [
            ['label' => 'Administrasi Umum', 'path' => 'administrasi-umum'],
            ['label' => 'Administrasi Penduduk', 'path' => 'administrasi-penduduk'],
            ['label' => 'Administrasi Pembangunan', 'path' => 'administrasi-pembangunan'],
            ['label' => 'Arsip Desa', 'path' => 'arsip-desa'],
            ['label' => 'Buku Ekspedisi', 'path' => 'buku-ekspedisi'],
            ['label' => 'Buku Lembaran dan Berita Desa', 'path' => 'buku-lembaran-dan-berita-desa'],
            ['label' => 'Buku Tanah Kas Desa', 'path' => 'buku-tanah-kas-desa'],
            ['label' => 'Buku Tanah di Desa', 'path' => 'buku-tanah-di-desa'],
            ['label' => 'Buku Inventaris dan Kekayaan Desa', 'path' => 'buku-inventaris-desa'],
            ['label' => 'Buku Mutasi Penduduk', 'path' => 'buku-mutasi-penduduk'],
            ['label' => 'Buku Rekapitulasi Jumlah Penduduk', 'path' => 'buku-administrasi/rekapitulasi-penduduk'],
            ['label' => 'Buku Penduduk Sementara', 'path' => 'buku-penduduk-sementara'],
            ['label' => 'Buku KTP dan KK', 'path' => 'buku-ktp-dan-kk'],
            ['label' => 'Buku Rencana Kerja Pembangunan', 'path' => 'buku-rencana-kerja-pembangunan'],
            ['label' => 'Bumindes Kegiatan Pembangunan', 'path' => 'bumindes-kegiatan-pembangunan'],
            ['label' => 'Kader Pemberdayaan Masyarakat', 'path' => 'kader-pemberdayaan-masyarakat'],
            ['label' => 'Buku Inventaris Hasil - Hasil Pembangunan', 'path' => 'buku-hasil-pembangunan'],
        ],
    ],
    [
        'label' => 'Keuangan',
        'items' => [
            ['label' => 'APBDes', 'path' => 'apbdes'],
            ['label' => 'Impor data', 'path' => 'keuangan/impor'],
            ['label' => 'Laporan', 'path' => 'keuangan/laporan'],
            ['label' => 'Input data', 'path' => 'keuangan/input'],
            ['label' => 'Laporan manual', 'path' => 'keuangan/laporan-manual'],
            ['label' => 'Laporan APBDes', 'path' => 'keuangan/laporan-apbdes'],
        ],
    ],
    [
        'label' => 'Analisis',
        'items' => [
            ['label' => 'Kategori', 'path' => 'analisis/kategori'],
            ['label' => 'Indikator', 'path' => 'analisis/indikator'],
            ['label' => 'Klasifikasi', 'path' => 'analisis/klasifikasi'],
            ['label' => 'Periode', 'path' => 'analisis/periode'],
            ['label' => 'Respon', 'path' => 'analisis/respon'],
            ['label' => 'Laporan', 'path' => 'analisis/laporan'],
            ['label' => 'Statistik jawaban', 'path' => 'analisis/statistik-jawaban'],
            ['label' => 'Master analisis', 'path' => 'analisis/master'],
        ],
    ],
    [
        'label' => 'Bantuan',
        'items' => [
            ['label' => 'Program bantuan', 'path' => 'bantuan/program'],
            ['label' => 'Peserta bantuan', 'path' => 'bantuan/peserta'],
        ],
    ],
    [
        'label' => 'Pertanahan',
        'items' => [
            ['label' => 'Daftar persil', 'path' => 'pertanahan/persil'],
            ['label' => 'C-Desa', 'path' => 'pertanahan/c-desa'],
            ['label' => 'Pembangunan', 'path' => 'pertanahan/pembangunan'],
        ],
    ],
    [
        'label' => 'Lapak',
        'items' => [
            ['label' => 'Kategori lapak', 'path' => 'lapak/kategori'],
            ['label' => 'Produk lapak', 'path' => 'lapak/produk'],
            ['label' => 'Pelapak', 'path' => 'lapak/pelapak'],
        ],
    ],
    [
        'label' => 'Pengaduan',
        'items' => [['label' => 'Daftar pengaduan', 'path' => 'pengaduan']],
    ],
    [
        'label' => 'Pemetaan',
        'items' => [
            ['label' => 'Peta', 'path' => 'pemetaan/peta'],
            ['label' => 'Pengaturan peta', 'path' => 'pemetaan/pengaturan', 'admin_only' => true],
            ['label' => 'Rencana', 'path' => 'pemetaan/rencana'],
            ['label' => 'Titik', 'path' => 'pemetaan/titik'],
            ['label' => 'Garis', 'path' => 'pemetaan/garis'],
            ['label' => 'Jalur', 'path' => 'pemetaan/jalur'],
            ['label' => 'Area', 'path' => 'pemetaan/area'],
            ['label' => 'Poligon', 'path' => 'pemetaan/poligon'],
        ],
    ],
    [
        'label' => 'Hubung Warga',
        'items' => [
            ['label' => 'Kirim pesan', 'path' => 'hubung-warga/kirim-pesan'],
            ['label' => 'Daftar kontak', 'path' => 'hubung-warga/daftar-kontak'],
            ['label' => 'Grup kontak', 'path' => 'hubung-warga/grup-kontak'],
        ],
    ],
    [
        'label' => 'Pengaturan',
        'items' => [
            ['label' => 'Modul', 'path' => 'modul', 'admin_only' => true],
            ['label' => 'Tenant/desa', 'path' => 'tenants', 'admin_only' => true],
            ['label' => 'Aplikasi', 'path' => 'aplikasi', 'admin_only' => true],
            ['label' => 'Pengguna', 'path' => 'pengguna', 'admin_only' => true],
            ['label' => 'Database', 'path' => 'database', 'admin_only' => true],
            ['label' => 'Info Sistem', 'path' => 'info-sistem', 'admin_only' => true],
            ['label' => 'Pengaturan Grup', 'path' => 'pengaturan-grup', 'admin_only' => true],
            ['label' => 'QR Code', 'path' => 'qrcode'],
            ['label' => 'Optimasi Gambar', 'path' => 'optimasi-gambar', 'admin_only' => true],
        ],
    ],
    [
        'label' => 'Admin Web',
        'items' => [
            ['label' => 'Artikel', 'path' => 'admin-web/artikel'],
            ['label' => 'Widget', 'path' => 'admin-web/widget'],
            ['label' => 'Menu', 'path' => 'admin-web/menu'],
            ['label' => 'Komentar', 'path' => 'admin-web/komentar'],
            ['label' => 'Galeri', 'path' => 'admin-web/galeri'],
            ['label' => 'Media Sosial', 'path' => 'admin-web/media-sosial'],
            ['label' => 'Slider', 'path' => 'admin-web/slider'],
            ['label' => 'Teks Berjalan', 'path' => 'admin-web/teks-berjalan'],
            ['label' => 'Pengunjung', 'path' => 'admin-web/pengunjung'],
            ['label' => 'Pengaturan', 'path' => 'admin-web/pengaturan'],
            ['label' => 'Kategori', 'path' => 'admin-web/kategori'],
            ['label' => 'Tema', 'path' => 'admin-web/tema', 'admin_only' => true],
            ['label' => 'Sinergi Program', 'path' => ''],
        ],
    ],
    [
        'label' => 'Layanan Mandiri',
        'items' => [
            ['label' => 'Pendaftar layanan mandiri', 'path' => 'pendaftar-layanan-mandiri', 'admin_only' => true],
            ['label' => 'Kotak pesan', 'path' => 'kotak-pesan', 'admin_only' => true],
            ['label' => 'Pengaturan', 'path' => 'pengaturan-layanan-mandiri', 'admin_only' => true],
            ['label' => 'Pendapat', 'path' => ''],
            ['label' => 'Gawai layanan', 'path' => ''],
        ],
    ],
    [
        'label' => 'Anjungan',
        'items' => [
            ['label' => 'Daftar anjungan', 'path' => 'daftar-anjungan'],
            ['label' => 'Menu', 'path' => 'menu-anjungan'],
            ['label' => 'Pengaturan', 'path' => 'pengaturan-anjungan'],
        ],
    ],
    [
        'label' => 'Satu Data',
        'items' => [
            ['label' => 'DTKS', 'path' => 'dtks'],
        ],
    ],
    [
        'label' => 'Buku Tamu',
        'items' => [
            ['label' => 'Data tamu', 'path' => 'data-tamu'],
            ['label' => 'Data kepuasan', 'path' => 'data-kepuasan'],
            ['label' => 'Data pertanyaan', 'path' => 'data-pertanyaan'],
            ['label' => 'Data keperluan', 'path' => 'data-keperluan'],
        ],
    ],
];

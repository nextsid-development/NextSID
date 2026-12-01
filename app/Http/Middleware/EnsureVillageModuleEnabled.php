<?php

namespace App\Http\Middleware;

use App\Models\VillageModule;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureVillageModuleEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $relativePath = trim((string) $request->attributes->get('admin_relative_path', ''), '/');
        $moduleKey = $this->moduleKeyForPath($relativePath);
        if ($moduleKey === null && preg_match('~(?:^|/)lapak(?:/|$)~', $request->path())) {
            $moduleKey = 'lapak';
        }

        if ($moduleKey === null || ! Schema::hasTable('village_modules')) {
            return $next($request);
        }

        $module = VillageModule::query()->find($moduleKey);
        abort_if($module !== null && (! $module->is_available || ! $module->is_enabled), 404);

        return $next($request);
    }

    private function moduleKeyForPath(string $path): ?string
    {
        return collect([
            'identitas-desa' => 'info-desa',
            'pemerintahan-desa' => 'pemerintahan-desa',
            'wilayah' => 'wilayah-administratif',
            'status-desa' => 'status-desa',
            'penduduk' => 'kependudukan',
            'keluarga' => 'kependudukan',
            'rumah-tangga' => 'kependudukan',
            'pendaftar-layanan-mandiri' => 'layanan-mandiri',
            'pengaturan-layanan-mandiri' => 'layanan-mandiri',
            'kotak-pesan' => 'layanan-mandiri',
            'pendapat' => 'layanan-mandiri',
            'gawai-layanan' => 'layanan-mandiri',
            'kelompok' => 'kependudukan',
            'kategori-kelompok' => 'kependudukan',
            'data-suplemen' => 'kependudukan',
            'statistik-kependudukan' => 'kependudukan',
            'laporan-bulanan' => 'kependudukan',
            'laporan-kelompok-rentan' => 'kependudukan',
            'laporan-penduduk' => 'kependudukan',
            'lembaga-desa' => 'info-desa',
            'kategori-lembaga' => 'info-desa',
            'calon-pemilih' => 'calon-pemilih',
            'surat' => 'layanan-surat',
            'pengaturan-surat' => 'layanan-surat',
            'klasifikasi-surat' => 'layanan-surat',
            'jenis-layanan-surat' => 'layanan-surat',
            'permohonan-surat' => 'layanan-surat',
            'pemetaan' => 'pemetaan',
            'buku-administrasi' => 'buku-administrasi-desa',
            'administrasi-umum' => 'buku-administrasi-desa',
            'administrasi-penduduk' => 'buku-administrasi-desa',
            'administrasi-pembangunan' => 'buku-administrasi-desa',
            'arsip-desa' => 'buku-administrasi-desa',
            'buku-ekspedisi' => 'buku-administrasi-desa',
            'buku-lembaran-dan-berita-desa' => 'buku-administrasi-desa',
            'buku-tanah-kas-desa' => 'buku-administrasi-desa',
            'buku-tanah-di-desa' => 'buku-administrasi-desa',
            'buku-inventaris-desa' => 'buku-administrasi-desa',
            'buku-mutasi-penduduk' => 'buku-administrasi-desa',
            'buku-penduduk-sementara' => 'buku-administrasi-desa',
            'buku-ktp-dan-kk' => 'buku-administrasi-desa',
            'buku-rencana-kerja-pembangunan' => 'buku-administrasi-desa',
            'buku-hasil-pembangunan' => 'buku-administrasi-desa',
            'bumindes-kegiatan-pembangunan' => 'buku-administrasi-desa',
            'kader-pemberdayaan-masyarakat' => 'buku-administrasi-desa',
            'surat-masuk' => 'sekretariat',
            'surat-keluar' => 'sekretariat',
            'informasi-publik' => 'sekretariat',
            'inventaris' => 'sekretariat',
            'produk-hukum' => 'sekretariat',
            'apbdes' => 'keuangan',
            'keuangan' => 'keuangan',
            'analisis' => 'analisis',
            'bantuan' => 'bantuan',
            'pertanahan' => 'pertanahan',
            'lapak' => 'lapak',
            'pengaduan' => 'pengaduan',
            'stunting' => 'kesehatan',
            'vaksin' => 'kesehatan',
            'pendataan-kesehatan' => 'kesehatan',
            'pemantauan-kesehatan' => 'kesehatan',
            'admin-web' => 'admin-web',
            'pengaturan-grup' => 'pengaturan',
            'pengguna' => 'pengaturan',
            'aplikasi' => 'pengaturan',
            'info-sistem' => 'pengaturan',
            'optimasi-gambar' => 'pengaturan',
            'qrcode' => 'pengaturan',
            'database' => 'pengaturan',
            'jam-kerja' => 'kehadiran',
            'hari-libur' => 'kehadiran',
            'kehadiran' => 'kehadiran',
            'rekapitulasi-kehadiran' => 'kehadiran',
            'pengaduan-kehadiran' => 'kehadiran',
            'alasan-keluar' => 'kehadiran',
            'daftar-anjungan' => 'anjungan',
            'menu-anjungan' => 'anjungan',
            'pengaturan-anjungan' => 'anjungan',
            'lapak' => 'lapak',
            'dtks' => 'satu-data',
            'data-tamu' => 'buku-tamu',
            'data-kepuasan' => 'buku-tamu',
            'data-pertanyaan' => 'buku-tamu',
            'data-keperluan' => 'buku-tamu',
        ])->first(fn ($moduleKey, $prefix) => $path === $prefix || str_starts_with($path, $prefix.'/'), null);
    }
}

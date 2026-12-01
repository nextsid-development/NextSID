# Berkontribusi ke NextSID

NextSID mulai dikembangkan pada 1 Desember 2026. Pengembangan berlangsung terbuka, tetapi proyek belum menyediakan rilis stabil. Gunakan issue untuk melaporkan masalah dan pull request untuk mengusulkan perubahan pada [repository NextSID](https://github.com/nextsid-development/NextSID).

## Sebelum mengirim perubahan

- Jelaskan kebutuhan desa dan workflow yang berubah; jangan mengklaim parity OpenSID hanya berdasarkan kemiripan tampilan.
- Tambahkan atau jalankan tes yang mencakup perilaku yang berubah. Jangan memasukkan database, unggahan desa, konfigurasi tenant, kredensial, token tunnel, atau `.env`.
- Pertahankan pemisahan tenant serta hak akses, dan gunakan nama/identitas contoh generik.
- Jangan menyalin kode atau aset dari proyek lain tanpa memastikan hak dan syarat lisensinya. OpenSID dapat menjadi acuan perilaku, format, dan workflow; kode/aset upstream tetap tunduk pada lisensi masing-masing.
- Pertahankan pemberitahuan lisensi dependensi. Lihat [THIRD-PARTY-NOTICES.md](./THIRD-PARTY-NOTICES.md).

## Header berkas sumber baru

Untuk berkas sumber baru, gunakan header ringkas yang sesuai dengan bahasa dan gaya proyek:

```text
NextSID
Sistem informasi desa untuk desa digital
Copyright (c) 2026 NextSID Development
SPDX-License-Identifier: MIT
https://github.com/nextsid-development/NextSID
```

Header tersebut bukan pengganti teks lisensi. Teks MIT kanonis disimpan satu kali pada [LICENSE](./LICENSE); salinan atau bagian substansial perangkat lunak harus tetap disertai pemberitahuan hak cipta dan izin MIT.

## Status rilis

Versi yang tampil pada aplikasi adalah versi pengembangan. Belum ada GitHub Release atau paket hosting siap pakai; jangan menyebut build dari branch sebagai rilis stabil.

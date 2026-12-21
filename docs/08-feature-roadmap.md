# Roadmap Fitur Final

## Prioritas 1 — MVP
- Halaman publik: beranda, profil/pemerintahan, berita, pengumuman, agenda, galeri, layanan informatif/unduhan formulir resmi, pembangunan sebagai konten terverifikasi, potensi/UMKM bila data dan izin tersedia, kontak.
- Dashboard /admin dalam satu aplikasi Laravel: autentikasi, tiga role tetap/multi-role, otorisasi, tugas Editor, manajemen konten/media, workflow, log.
- Homepage Management oleh Super Admin: fixed sections, teks/media/tombol, urutan/aktif, preview dan publish snapshot.
- Section statistik tersedia, tetapi nilainya hanya muncul jika data resmi, sumber dan tanggal verifikasi tersedia. Tanpa itu section tetap nonaktif.
- Aksesibilitas/responsivitas dasar, data governance, backup/recovery planning.

## Prioritas 2 — Pengembangan setelah MVP
Statistik desa terverifikasi yang lebih lengkap/analitik, transparansi dokumen lanjutan, peta interaktif, direktori fasilitas umum, direktori UMKM lebih lengkap, pencarian global, arsip dokumen publik dan SEO/analitik lanjutan. Keberadaan section statistik di homepage MVP tidak berarti dataset statistik harus diisi sebelum sumber resmi tersedia.

## Prioritas 3 — Masa depan
Pengajuan surat online, tracking, notifikasi pengajuan, aspirasi/pengaduan digital, dan integrasi sistem lain; memerlukan analisis operasional, privasi, keamanan, dan persetujuan terpisah.

## Urutan kerja rekomendasi
1. Tetapkan pemilik data, penanggung jawab persetujuan dan role.
2. Finalkan model database, otorisasi, workflow, dan homepage snapshots.
3. Implementasikan fondasi dashboard aman dan CMS.
4. Sambungkan halaman publik hanya ke konten Published.
5. Validasi data resmi, keamanan, responsivitas, aksesibilitas, backup, serta panduan operator.
6. Rilis setelah hosting/domain dan prosedur pemulihan disetujui.


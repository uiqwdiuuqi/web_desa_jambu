# Peran dan Matriks Hak Akses Final

Hanya ada tiga role tetap: Super Admin, Administrator, Editor. Role baru tidak dapat dibuat bebas. Satu akun dapat memiliki beberapa role melalui user_roles; izin efektif merupakan gabungan. Tidak ada gabungan role yang setara atau melebihi Super Admin kecuali Super Admin benar-benar ditugaskan.

## Peran
- **Super Admin:** kendali tertinggi. Mengakses seluruh dashboard; membuat/mengelola akun; memberi/mencabut role; mengelola seluruh konten, homepage, menu/footer, media, pengaturan, keamanan, dan log; memulihkan akses. Dapat menerbitkan konten sendiri dengan activity log.
- **Administrator:** pengelola operasional. Mengelola berita, pengumuman, agenda, galeri, layanan, potensi/UMKM, profil sesuai kewenangan; membuat tugas Editor; mengubah semua draf Editor; memeriksa dan menerbitkan konten Editor. Dapat menerbitkan konten operasionalnya sendiri langsung dengan audit. Tidak mengelola role, Super Admin, pengaturan global homepage, atau keamanan inti.
- **Editor:** membuat berita dan draf modul yang ditugaskan, mengunggah media, mengirim untuk diperiksa. Tidak menerbitkan; tidak mengelola pengguna/role/homepage/konfigurasi/log; tidak menghapus konten di luar tanggung jawabnya.

## Matriks
| Aksi | Publik/warga | Editor | Administrator | Super Admin |
|---|---|---|---|---|
| Baca konten terbit | Ya | Ya | Ya | Ya |
| Baca draf | Tidak | Milik/tugas | Semua | Semua |
| Kelola draf konten tugas | Tidak | Ya | Ya, semua | Ya, semua |
| Buat/ubah tugas konten | Tidak | Tidak | Ya | Ya |
| Kirim draf untuk review | Tidak | Ya | Opsional | Opsional |
| Review/publish konten Editor | Tidak | Tidak | Ya | Ya |
| Publish konten operasional sendiri | Tidak | Tidak | Ya, dengan audit | Ya, dengan audit |
| Kelola homepage, menu/footer, pengaturan global | Tidak | Tidak | Tidak | Ya |
| Kelola media | Tidak | Tugasnya | Operasional | Semua |
| Buat/nonaktifkan akun dan memberi/mencabut role | Tidak | Tidak | Tidak | Ya |
| Konfigurasi keamanan inti dan pemulihan akses | Tidak | Tidak | Tidak | Ya |
| Melihat activity log | Tidak | Tidak | Cakupan operasional sesuai izin | Semua |
| Mengirim pengajuan layanan online | Tidak tersedia | Tidak tersedia | Tidak tersedia | Tidak tersedia |

## Multi-role dan prioritas
Gabungkan izin dari role yang ditugaskan. Role Super Admin memberi kendali tertinggi; Administrator + Editor tetap tidak memberi akses Super Admin. Endpoint, objek, perubahan role, serta akses homepage diperiksa backend dengan Policies/Gates. UI tidak menjadi kontrol akses.

## Perlindungan Super Admin
- Selalu pertahankan minimal satu Super Admin aktif.
- Tolak penghapusan/penonaktifan Super Admin terakhir dan pencabutan role terakhirnya.
- Hanya Super Admin dapat mengangkat Super Admin lain; user biasa tidak dapat self-promote.
- Perubahan role/status mencatat aktor, target, perubahan, waktu.
- Bootstrap Super Admin pertama melalui perintah Artisan khusus; tanpa password default produksi.
- Sediakan prosedur pemulihan akses yang diverifikasi dan diaudit.

## Penonaktifan akun
Super Admin menonaktifkan akun dengan status, mencabut sesi aktif, dan mempertahankan atribusi konten/log. Jangan menghapus user secara rutin. Penonaktifan terakhir Super Admin ditolak server-side.


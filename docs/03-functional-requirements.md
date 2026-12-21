# Kebutuhan Fungsional Final

## Website publik — MVP
| ID | Kebutuhan |
|---|---|
| FR-P01 | Beranda memuat section fixed-key yang aktif, konfigurasi snapshot Published, dan konten dinamis terbit dari modul sumber. |
| FR-P02 | Profil/sejarah/geografi/pemerintahan dapat dibaca hanya jika datanya tersedia dan diverifikasi. |
| FR-P03 | Berita memiliki daftar, kategori, detail, pagination; hanya Published yang terlihat. |
| FR-P04 | Pengumuman aktif tampil sesuai status dan masa berlaku resmi. |
| FR-P05 | Agenda tampil dengan waktu/lokasi terkonfirmasi; pembatalan/kedaluwarsa ditangani. |
| FR-P06 | Galeri hanya menampilkan media yang disetujui dan diizinkan. |
| FR-P07 | Pelayanan memuat persyaratan, prosedur, waktu/biaya resmi, formulir unduhan jika tersedia, dan kontak. Tidak ada pengajuan daring. |
| FR-P08 | Pembangunan, potensi, dan UMKM diterbitkan hanya dengan sumber dan izin yang sesuai. |
| FR-P09 | Kontak menampilkan kanal resmi terverifikasi. |
| FR-P10 | Section statistik tersedia dalam konfigurasi homepage MVP, tetapi nonaktif/kosong sampai nilai memiliki sumber dan tanggal verifikasi. Angka contoh tidak boleh dianggap data desa. |

## Dashboard — MVP
| ID | Kebutuhan |
|---|---|
| FR-A01 | Dashboard memakai prefix /admin, autentikasi, otorisasi backend, dan layout terpisah. |
| FR-A02 | Tiga role tetap: Super Admin, Administrator, Editor; multi-role; akses dibatasi role, kepemilikan, tugas, dan status akun. |
| FR-A03 | Editor menyusun/mengirim draf; Administrator meninjau/menerbitkan konten Editor; Administrator dan Super Admin dapat menerbitkan konten operasional sendiri dengan activity log. |
| FR-A04 | Modul konten: berita, pengumuman, agenda, galeri, profil, pembangunan informasional, pelayanan, potensi/UMKM kondisional, halaman, media. |
| FR-A05 | Super Admin mengelola homepage section tetap, urutan, teks, gambar, tombol, aktif/nonaktif, preview dan publikasi snapshot. |
| FR-A06 | Administrator membuat tugas Editor; assignment sederhana mencatat pemberi, penerima, status, tanggal. |
| FR-A07 | Media tervalidasi berdasarkan tipe, ukuran, izin, dan public/private state. |
| FR-A08 | Dashboard menampilkan statistik dari database, bukan angka hard-coded. |
| FR-A09 | Aktivitas penting dicatat tanpa rahasia/data sensitif. |

## Publikasi
Status final: Draft, Pending Review, Revision Required, Published, Archived. Draft/revisi tidak publik. Halaman umum hanya mengambil snapshot Published. Konten terbit tetap tersedia saat revisi baru ditinjau. Detail transisi terdapat di 11-content-workflow-final.md.

## Prioritas
Homepage Management adalah MVP; section statistik disediakan tetapi nilainya bergantung pada data resmi terverifikasi. Pengolahan statistik lebih luas, transparansi lanjutan, peta, direktori fasilitas umum, pencarian global, dan analitik merupakan pengembangan berikutnya. Pengajuan surat, tracking, pembayaran, pengaduan digital, dan integrasi tetap di luar MVP.

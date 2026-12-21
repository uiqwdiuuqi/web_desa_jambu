# Perencanaan Database Awal

**Status:** rancangan konseptual awal untuk ditinjau; bukan schema final dan tidak boleh langsung dianggap sebagai migration. Target MySQL/MariaDB.

**Status implementasi:** file migration untuk struktur aplikasi kini tersedia di `database/migrations/`. File tersebut mendefinisikan struktur, tetapi tidak membuktikan migration sudah diterapkan pada database runtime; kondisi database runtime belum diverifikasi. Seeder yang tersedia menyiapkan role sistem, bukan data konten desa atau akun Super Admin.

## Entitas usulan
| Entitas | Fungsi/atribut konseptual | Klasifikasi |
|---|---|---|
| users | akun petugas, nama, email, password hash, status aktif | Internal |
| roles | kode dan nama Super Admin, Administrator, Editor | Internal |
| user_roles | pivot multi-role: user_id, role_id, assigned_by, timestamps | Internal |
| village_profiles | satu profil terstruktur, sejarah, visi/misi, geografi, demografi terverifikasi | Publik setelah persetujuan |
| village_officials | nama/jabatan/unit/masa tugas/foto dengan status publikasi | Publik setelah verifikasi |
| news | judul, slug, isi, penulis, pemeriksa, kategori, media, status, tanggal | Publik bila terbit |
| categories, tags, news_tags | kategori berita; tag many-to-many | Publik sesuai konten |
| announcements | isi, prioritas, masa berlaku, penulis/pemeriksa, status | Publik bila terbit dan berlaku |
| agendas | kegiatan, tanggal/waktu/lokasi, media, status | Publik bila terbit |
| galleries, gallery_items | album dan item media dengan urutan/caption/alt | Publik bila terbit |
| services, service_documents | informasi layanan dan tautan dokumen publik | Publik bila terbit |
| village_potentials, umkms | potensi/usaha dengan status dan izin publikasi | Publik bila disetujui |
| pages | halaman publik statis tambahan dengan status | Publik bila terbit |
| media | metadata path/disk/MIME/ukuran/uploader/visibilitas | Internal atau publik |
| settings | konfigurasi website yang diizinkan, bukan rahasia | Internal/sebagian publik |
| activity_logs | aktor, aksi, subjek, waktu, metadata redacted | Internal |
| content_revisions | snapshot revisi, tipe/id konten, nomor, pembuat, waktu | Internal |

## Relasi konseptual
- users N—M roles melalui user_roles; pasangan user_id/role_id unik.
- users 1—N konten sebagai penulis, pemeriksa, penugasan, dan unggahan.
- categories 1—N news; news N—M tags melalui news_tags.
- galleries 1—N gallery_items, masing-masing item menunjuk media.
- services 1—N service_documents, tiap dokumen menunjuk media.
- media menggunakan FK/pivot khusus modul; content_revisions memakai content_type/id terbatas dan divalidasi aplikasi.
- Profil utama berupa singleton; daftar perangkat dapat berisi banyak baris.

## Constraint, histori, dan penghapusan
Rancangan PK/FK, unique/index, timestamps, arsip, revisions, dan media ada di 14-database-decisions.md. Arah awal: role slug/email/slug konten unik; FK berindeks; status+published_at, tanggal berlaku dan tanggal agenda diindeks. User dinonaktifkan dan konten diarsipkan sebagai kebijakan lifecycle. Soft delete harus dibedakan dari arsip/nonaktif: kolom `deleted_at` atau penggunaan trait `SoftDeletes` tidak ditemukan pada migration/model yang diperiksa. Kebijakan log append-only juga perlu dibedakan dari mekanisme penegakan yang benar-benar tersedia. Tidak ada tabel permohonan warga, identitas, tracking, pembayaran, atau pengaduan pada rancangan ini.

## ERD
ERD konseptual terbaru berada di 14-database-decisions.md dan menggantikan diagram awal dokumen ini. Berbeda dari status dokumen perencanaan awal, migration implementasi fitur kini tersedia di `database/migrations/`, termasuk struktur role/media, profil desa, konten, workflow, homepage, dan statistik. Keberadaan file tersebut hanya menunjukkan struktur yang didefinisikan; penerapannya pada database runtime belum diverifikasi.



## Penambahan dari Prompt 02.6
Tambahkan secara konseptual: user_roles untuk multi-role; content_assignments untuk tugas editor sederhana; homepage_sections untuk section homepage tetap; village_statistics untuk nilai statistik bersumber/verifikasi. Snapshot draft/publik homepage memakai content_revisions atau rancangan versi sederhana yang disetujui. Rincian dan ERD terbaru wajib mengikuti 14-database-decisions.md serta 17-homepage-content-management.md. Daftar tambahan ini merupakan kebutuhan/perencanaan awal, bukan bukti status database runtime; beberapa struktur terkait kini didefinisikan dalam file migration.

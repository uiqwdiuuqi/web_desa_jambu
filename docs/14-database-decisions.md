# Keputusan Database dan Media

Dokumen ini adalah rancangan konseptual; bukan schema SQL atau migration. Aturan dan invariant di dalamnya merupakan keputusan desain, bukan bukti bahwa seluruh perilaku telah diterapkan. Target basis data MySQL/MariaDB. File migration implementasi tersedia di `database/migrations/`, tetapi keberadaannya tidak membuktikan migration telah diterapkan pada database runtime; kondisi database runtime belum diverifikasi.

## Aturan umum
- Primary key BIGINT unsigned auto-increment; foreign key menggunakan tipe yang sama.
- Timestamps created_at/updated_at pada tabel yang berubah; event audit memakai created_at.
- Unique: users.email, roles.slug, user_roles(user_id, role_id), slug per modul, tags.slug, categories.slug, homepage_sections.section_key, settings.key; join table memakai unique pair.
- Index FK, status+published_at, announcements.valid_until, agendas.starts_at, assignment recipient/status, dan content type/id.
- FK historis dirancang memakai RESTRICT/NO ACTION; cascade hanya untuk join murni yang aman. Konten direncanakan diarsipkan dan user dinonaktifkan. Log append-only serta purge media setelah pemeriksaan referensi, backup, dan retensi adalah kebijakan desain; mekanisme penegakannya belum seluruhnya diverifikasi.
- Role tetap tiga jenis dan policy ditetapkan dalam kode; tidak ada role bebas atau tabel permissions dinamis. Multi-role lewat user_roles. Izin efektif gabungan; super admin guard selalu diperiksa backend.
- User/role assignments memakai created/updated timestamps dan assigned_by. Penetapan role, publikasi, assignment, serta perubahan homepage dicatat.

## Entitas, kolom kunci, dan foreign key konseptual
Semua entitas menggunakan id PK kecuali pivot murni. Kolom umum yang berulang diringkas sebagai created_at/updated_at.

| Entitas | Atribut/foreign key utama | Constraint/indeks penting |
|---|---|---|
| users | name, email, password (Laravel hash), is_active | email unique; is_active index |
| roles | slug, name | slug unique; hanya 3 slug tetap |
| user_roles | user_id FK, role_id FK, assigned_by FK users | pair unique; index FK |
| village_profiles | profile_key fixed main, content fields, source, verified_at/by, status, updated_by FK users nullable, cover_media_id FK media nullable | profile_key unique; status index |
| village_officials | village_profile_id FK, name, title, term, photo_media_id FK nullable, status, source, updated_by FK users nullable | status/order index |
| news | title, slug, body, author_id/reviewer_id FK users, category_id FK, cover_media_id FK, status, valid/publish dates | slug unique; status+published_at |
| categories | name, slug | slug unique |
| tags | name, slug | slug unique |
| news_tags | news_id FK, tag_id FK | pair unique |
| announcements | title/body, priority, valid_from/until, author/reviewer FK, status | status+valid_until |
| agendas | title/body, starts_at/ends_at, location, media_id FK, author/reviewer FK, status | status+starts_at |
| galleries | title/description/status/owner FK | status/order |
| gallery_items | gallery_id FK, media_id FK, order, caption, alt_text | gallery/order index |
| services | title/slug, requirements/procedure, official time/fee, source/verification, status, editor/admin FKs | slug unique; status index |
| service_documents | service_id FK, media_id FK, label, order | service/order index |
| village_potentials | category/title/description/source/status/media_id FK | status/category index |
| umkms | name/products/contact optional/consent/source/status/media_id FK | no public contact without consent |
| pages | title/slug/body/status/author/reviewer FK | slug unique; status index |
| media | disk/path, original_name_safe, MIME, size, uploader_id FK, alt/caption, visibility/status, rights/source | disk+path unique; MIME/size indexed if needed |
| settings | key/value validated, updated_by FK users nullable, media_id FK nullable for logo/media settings | key unique; no secrets |
| activity_logs | actor_id FK users nullable, action, subject_type/id, safe metadata, created_at | actor/action/time indexes; kebijakan append-only |
| content_revisions | content_type/id allowlist, revision_number, snapshot, created_by FK users, status, created_at, published_by FK users nullable | unique type+id+revision |
| content_assignments | content_type/id allowlist, assigned_by/assigned_to FK users, status, assigned_at, due_at nullable | target/recipient/status indexes |
| homepage_sections | fixed section_key, updated_by FK nullable, published_revision_id FK content_revisions nullable until first publish | section_key unique; published_revision_id nullable unique FK; pointer index |
| homepage_revision_media | content_revision_id FK, media_id FK, usage_key | unique (content_revision_id, usage_key); media_id index | Retain asset reference with its immutable revision |
| village_statistics | label/value/unit, source, as_of_date, verified_at/by FK users, status | only verified values public |

## Kardinalitas
- users N—M roles through user_roles.
- users 1—N content as author/reviewer; users 1—N uploaded media, activity logs, revisions, assigned/received tasks.
- categories 1—N news; news N—M tags through news_tags.
- village_profiles has exactly one primary row enforced by profile_key=main unique; one profile has zero or many village_officials, and each official belongs to exactly one profile via village_profile_id.
- galleries 1—N gallery_items; each gallery_item references one media record.
- services 1—N service_documents; each service_document references one media record.
- Media references use explicit module FKs/pivots, not generic polymorphic media relations.
- Homepage snapshot assets use homepage_revision_media with direct revision and media foreign keys; revision-to-section ownership remains allowlisted and validated by the backend.
- Homepage section keys are fixed; dynamic news/services/agendas/gallery/potentials/contacts are read from source modules and not duplicated in homepage config.
- content_revisions and content_assignments identify target records with content_type/content_id allowlists. These polymorphic references have no direct FK to every module table; application validates allowed types and confirms target existence. Activity log subject may use the same restricted pattern.

## ERD konseptual lengkap — relasi dan kardinalitas

Notasi Mermaid: || = tepat satu, o| = nol atau satu, o{ = nol atau banyak.

```mermaid
erDiagram
  USERS ||--o{ USER_ROLES : user
  ROLES ||--o{ USER_ROLES : role
  USERS o|--o{ USER_ROLES : assigned_by
  VILLAGE_PROFILES ||--o{ VILLAGE_OFFICIALS : lists
  USERS o|--o{ VILLAGE_PROFILES : updated_by
  MEDIA o|--o{ VILLAGE_PROFILES : cover_media
  USERS o|--o{ VILLAGE_OFFICIALS : updated_by
  MEDIA o|--o{ VILLAGE_OFFICIALS : photo
  USERS ||--o{ NEWS : author
  USERS o|--o{ NEWS : reviewer
  CATEGORIES o|--o{ NEWS : category
  MEDIA o|--o{ NEWS : cover
  NEWS ||--o{ NEWS_TAGS : news
  TAGS ||--o{ NEWS_TAGS : tag
  USERS ||--o{ ANNOUNCEMENTS : author
  USERS o|--o{ ANNOUNCEMENTS : reviewer
  USERS ||--o{ AGENDAS : author
  USERS o|--o{ AGENDAS : reviewer
  MEDIA o|--o{ AGENDAS : image
  USERS ||--o{ GALLERIES : manager
  GALLERIES ||--o{ GALLERY_ITEMS : contains
  MEDIA ||--o{ GALLERY_ITEMS : item_media
  USERS ||--o{ SERVICES : updater
  SERVICES ||--o{ SERVICE_DOCUMENTS : contains
  MEDIA ||--o{ SERVICE_DOCUMENTS : document
  USERS ||--o{ VILLAGE_POTENTIALS : updater
  MEDIA o|--o{ VILLAGE_POTENTIALS : image
  USERS ||--o{ UMKMS : updater
  MEDIA o|--o{ UMKMS : image
  USERS ||--o{ PAGES : author
  USERS o|--o{ PAGES : reviewer
  USERS ||--o{ MEDIA : uploader
  USERS o|--o{ SETTINGS : updated_by
  MEDIA o|--o{ SETTINGS : media
  USERS o|--o{ ACTIVITY_LOGS : actor
  USERS ||--o{ CONTENT_REVISIONS : created_by
  USERS o|--o{ CONTENT_REVISIONS : published_by
  USERS ||--o{ CONTENT_ASSIGNMENTS : assigned_by
  USERS ||--o{ CONTENT_ASSIGNMENTS : assigned_to
  USERS o|--o{ HOMEPAGE_SECTIONS : updated_by
  CONTENT_REVISIONS ||--o{ HOMEPAGE_REVISION_MEDIA : snapshot_asset
  MEDIA ||--o{ HOMEPAGE_REVISION_MEDIA : media_asset
  CONTENT_REVISIONS o|--o| HOMEPAGE_SECTIONS : current_published_revision
  USERS o|--o{ VILLAGE_STATISTICS : verified_by
```

Relasi user-role memakai user_roles dengan FK user_id, role_id, dan assigned_by; assigned_by nullable hanya pada bootstrap Super Admin pertama. Relasi konten-media memakai FK langsung/pivot khusus. content_type/content_id pada CONTENT_REVISIONS, CONTENT_ASSIGNMENTS, dan subject ACTIVITY_LOGS adalah polymorphic terbatas tanpa FK universal. Validasi target dengan allowlist model, pemeriksaan record di backend, dan transaksi untuk perubahan.

## Penghapusan dan histori
Content is intended to be archived rather than routinely hard-deleted. Users are intended to be deactivated; role assignment changes are logged by the application. Restricting and auditing draft deletion, and checking media references and retention before deletion, are design policies; enforcement is not guaranteed by the database structure described here. content_revisions is designed to preserve snapshots; activity_logs records actor, action, time, and safe metadata. No citizen applications, NIK/KK, payment, tracking, or digital complaints tables are defined in this design.

## Media
Initial allowlist: JPEG/PNG/WebP images and PDF public documents; verify actual MIME and extension. Provisional cap: 5 MB image, 10 MB PDF, pending hosting approval. No direct video upload MVP. Random storage names; private drafts outside webroot; only approved public copies served publicly. Require appropriate alt/caption and publication rights; reject active/executable formats. These details remain provisional until hosting is selected.

## Perbandingan Rancangan dengan Implementasi Migration

Bagian ini membandingkan rancangan konseptual di atas dengan struktur yang didefinisikan oleh file migration dan model yang diperiksa. Perbandingan ini tidak menyatakan migration sudah dijalankan pada database runtime.

| Area | Rancangan dan implementasi yang ditemukan |
|---|---|
| News | Rancangan menyebut tanggal berlaku/publikasi. Migration berita mendefinisikan `published_at`; kolom `valid_from` dan `valid_until` tidak ditemukan pada migration yang diperiksa. |
| Announcements | Migration awal mendefinisikan isi, prioritas, masa berlaku, status, dan publikasi. Migration lanjutan `2026_12_17_180247_add_publication_fields_to_announcements_table.php` menambahkan `slug`, `summary`, `published_revision_id`, serta tabel `announcement_revision_media`. |
| Services | Migration memakai `author_id`, `reviewer_id`, dan `verified_by`; tidak mendefinisikan kolom editor/admin terpisah. Penugasan konten berada pada tabel `content_assignments` dengan target `content_type`/`content_id`, bukan FK langsung pada tabel `services`. |
| Settings | Nama kolom aktual pada migration dan model adalah `setting_key`, bukan `key`. Nilainya disimpan pada kolom `value`. |
| Activity log | `append-only` adalah kebijakan desain. Migration dan model `ActivityLog` yang diperiksa memvalidasi aktor/subjek serta metadata, tetapi tidak menunjukkan mekanisme yang mencegah update atau delete log. Karena itu sifat append-only belum dapat dianggap dijamin oleh database/model. |
| Penghapusan draft | Pembatasan dan pencatatan penghapusan draft merupakan aturan desain. Migration/model yang diperiksa tidak menunjukkan constraint database yang menjamin aturan tersebut atau hook penghapusan pada `ContentRevision`; jangan menyatakannya sebagai jaminan database. |
| Media | Migration memberi indeks pada `mime_type`. Indeks pada `size_bytes` tidak ditemukan pada migration yang diperiksa. |
| Seeder | `DatabaseSeeder` memanggil `RoleSeeder`, yang membuat/memperbarui tiga role sistem. Seeder tersebut tidak membuat akun Super Admin atau data konten desa. |
| Soft delete, archive, dan nonaktif | Kolom `deleted_at` dan trait `SoftDeletes` tidak ditemukan pada migration/model yang diperiksa. Implementasi memakai status arsip pada konten dan `is_active` pada user; ini berbeda dari soft delete. |

Perbedaan di atas mencatat implementasi saat ini tanpa mengganti keputusan konseptual yang masih berlaku. Aturan lifecycle, indeks opsional, dan kebutuhan yang belum tercermin dalam migration tetap merupakan keputusan desain sampai implementasi atau persetujuannya dikonfirmasi.

## Nullability, FK, indexes, and lifecycle

Semua PK NOT NULL dalam rancangan. created_at/updated_at NOT NULL pada tabel mutable; event audit memakai created_at. FK memakai tipe sama. Default penghapusan FK dirancang RESTRICT; CASCADE hanya untuk join murni. User direncanakan dinonaktifkan dan konten diarsipkan. Kebijakan log append-only bukan jaminan enforcement database/model yang diperiksa.

| Entitas/field | Wajib/nullability dan FK | Unique/index | Hapus/arsip |
|---|---|---|---|
| users.name, email, password (Laravel hash), is_active | NOT NULL | email unique; is_active index | Nonaktifkan; pertahankan atribusi |
| roles.slug, name | NOT NULL; hanya tiga slug tetap | slug unique | Role tetap; tidak bebas dibuat |
| user_roles.user_id, role_id | NOT NULL FK users/roles | pair unique; indeks FK | Cabut assignment dan log |
| user_roles.assigned_by | FK users; nullable hanya bootstrap Super Admin pertama | index | Audit tetap dipertahankan |
| village_profiles.profile_key | NOT NULL dan selalu main | unique; backend hanya menerima main, sehingga maksimal satu profil utama | Update/arsip field, bukan membuat profil utama kedua |
| village_profiles.updated_by, cover_media_id | Nullable saat bootstrap/tanpa gambar; FK users/media | indeks FK | Restrict media terpakai |
| village_officials.village_profile_id | NOT NULL FK village_profiles | index | Arsipkan riwayat jabatan |
| village_officials.name/title | Boleh belum lengkap saat Draft; wajib sebelum Published | status/order index | Arsipkan |
| news.author_id | NOT NULL FK users | index | User dinonaktifkan, tidak dihapus rutin |
| news.reviewer_id, category_id, cover_media_id | Nullable saat Draft; reviewer diisi saat review; kategori wajib hanya bila aturan publikasi mensyaratkan; cover opsional | indeks FK | Restrict media/kategori yang direferensikan |
| news.title, slug, body | Draft boleh belum lengkap; wajib sebelum Published; slug unik saat terisi | unique slug; status+published_at | Arsip, bukan hard-delete rutin |
| news.status, published_at | status NOT NULL dari lima status; published_at null sampai Published | composite index | Transisi dipertahankan |
| categories/tags name dan slug | NOT NULL; slug unique | unique slug | Restrict bila direferensikan; selain itu arsip |
| news_tags.news_id/tag_id | NOT NULL FK | unique pair | Cascade hanya untuk join cleanup |
| announcements/agenda author_id | NOT NULL FK; reviewer_id nullable sampai review | indeks FK | Pertahankan atribusi; arsipkan |
| valid_from/until dan starts_at/ends_at/location | Boleh null saat Draft; field bisnis wajib divalidasi sebelum Published | status/date indexes | Expired dikeluarkan dari daftar aktif lalu ditinjau |
| galleries/gallery_items | Gallery title/status wajib; gallery_id/media_id NOT NULL FK; caption/alt dapat null sesuai fungsi gambar | status/order/FK index; pair unik bila perlu | Arsip album; restrict media |
| services/service_documents | Penulis service wajib; requirements/procedure boleh belum lengkap saat Draft; service_id/media_id wajib untuk dokumen; fee/time nullable bila tidak ditetapkan resmi | slug/status/service-order index | Arsip; restrict media |
| village_potentials/umkms | Nama/status wajib sebelum Published; sumber/izin sebelum publik; kontak nullable dan hanya dengan consent; media opsional FK | status/category index | Arsip; cabut kontak publik jika consent ditarik |
| pages | author wajib; reviewer nullable sampai review; slug/title/body boleh belum lengkap saat Draft | unique slug/status index | Arsip |
| media | disk/path/MIME/size/uploader_id NOT NULL; caption/alt nullable; visibilitas/status NOT NULL | disk+path unique; MIME/size index bila diperlukan | Private sampai disetujui; purge setelah referensi/retensi/backup dicek |
| settings | key NOT NULL unique; value nullable/tervalidasi; updated_by FK nullable saat bootstrap | key unique | Tidak menyimpan rahasia; perubahan diaudit |
| activity_logs | action/time NOT NULL; actor nullable hanya untuk sistem/bootstrap; metadata aman nullable | actor/action/time index | Kebijakan append-only; enforcement belum terverifikasi |
| content_revisions | target/revision_number/snapshot/status/created_by NOT NULL; status hanya Draft, Pending Review, Revision Required, Published, Archived; published_by/published_at null sampai Published | unique target+revision; target/status index | Simpan snapshot; status Archived, jangan hapus rutin |
| content_assignments | target, assigned_by, assigned_to, status, assigned_at NOT NULL; due_at nullable | target/recipient/status index | Cancel/complete dan simpan audit |
| homepage_sections | fixed section_key NOT NULL unique; published_revision_id nullable sampai pertama publish FK revisions; updated_by nullable sebelum diedit | key unique; pointer unique FK index | Pertahankan row section; versi lewat revisions |
| homepage_revision_media | content_revision_id, media_id, usage_key NOT NULL FK | revision+usage unique; media index | Keep references with revision; restrict media deletion while referenced |
| village_statistics | label/status wajib; value/source/as_of_date/verified_at/verified_by boleh null saat Draft; seluruh sumber/tanggal/verifikator wajib sebelum Published | status/as_of_date index | Arsip nilai lama; jangan tampilkan yang belum diverifikasi |

## Invariant akses dan publikasi
- Query publik mensyaratkan status Published dan media berstatus approved/public. Draft tetap di storage privat; URL saja tidak memberi izin.
- Editor dapat membuka target hanya jika pemilik atau ada content_assignments aktif untuk user itu, akun aktif, dan modul diizinkan. Terapkan juga untuk URL/request langsung.
- Homepage publik hanya membaca homepage_sections.published_revision_id. Preview memerlukan otorisasi Super Admin dan revision Draft.
- Pergantian pointer snapshot dan status revisi berlangsung satu transaksi sambil mengunci row section; bila transaksi gagal, pointer Published lama tetap berlaku.
- Pemulihan menyalin snapshot Archived ke revision Draft baru; histori tidak ditimpa.


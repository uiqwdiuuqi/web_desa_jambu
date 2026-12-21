# Homepage Content Management

## Tujuan dan akses
Homepage Management adalah bagian MVP. Hanya Super Admin dapat mengubah konfigurasi global homepage. Administrator/editor tidak dapat mengubahnya. Layout, HTML, CSS, dan JavaScript tetap dikendalikan developer; tidak ada kode bebas atau page builder.

## Fixed sections
section_key allowlist tetap: hero, village_greeting, village_profile, statistics, services, news, announcements, agendas, potentials, gallery, contact. Key baru memerlukan perubahan kode.

| Section | Konfigurasi yang dapat diubah | Data sumber |
|---|---|---|
| Hero | Judul, subjudul, deskripsi, gambar, label/URL tombol, aktif/nonaktif | Media approved |
| Sambutan | Teks, nama/jabatan/foto yang disetujui, aktif | Data profil/perangkat resmi |
| Profil | Judul, deskripsi ringkas, gambar, label/tautan, aktif | village_profiles |
| Statistik | Judul dan aktif/nonaktif | village_statistics terverifikasi saja |
| Layanan | Judul/deskripsi, CTA, layanan unggulan | services Published |
| Berita | Judul/deskripsi, jumlah tampil, aktif | news Published |
| Pengumuman | Judul/deskripsi, jumlah tampil, aktif | announcements Published dan berlaku |
| Agenda | Judul/deskripsi, jumlah tampil, aktif | agendas Published |
| Potensi | Judul/deskripsi, filter/jumlah, aktif | village_potentials/umkms Published |
| Galeri | Judul/deskripsi, album/jumlah, aktif | galleries/gallery_items Published |
| Kontak/footer | Judul, deskripsi, tautan | Sumber kontak resmi yang ditetapkan; tidak digandakan |

Konten berita, layanan, agenda, galeri, potensi, kontak, dan statistik tidak disalin ke konfigurasi homepage. Homepage menyimpan presentasi dan referensi/limit; konten tetap berasal dari modul sumber.

## Mekanisme snapshot yang dipilih
MVP memakai content_revisions yang sudah direncanakan, bukan tabel homepage_versions khusus. Alternatif tabel versi khusus sedikit lebih mudah memberi FK spesifik tetapi menduplikasi revision/status/publish logic yang sudah ada dan menambah mekanisme. Pilihan content_revisions paling sederhana untuk MVP karena snapshot konten sudah dibutuhkan; kekurangannya content_type/content_id polymorphic tidak memiliki FK universal, sehingga dibatasi allowlist dan validasi backend. Ini menghindari dua mekanisme versi. Fixed section tetap berada di homepage_sections; setiap revision memiliki content_type homepage_section, content_id, revision_number, snapshot JSON tervalidasi, status final, created_by, published_by, dan published_at.

1. **Draft:** setiap penyimpanan membuat revisi status Draft. Snapshot hanya berisi field presentasi section, active, sort_order, dan referensi konten/media yang diizinkan.
2. **Preview:** endpoint preview memerlukan autentikasi Super Admin dan menerima revision ID draft yang dipilih. Akses publik tidak menerima parameter untuk membaca draft.
3. **Tampilan publik:** homepage_sections.published_revision_id menunjuk tepat ke snapshot Published aktif. Renderer hanya membaca melalui pointer tersebut.
4. **Publikasi atomik:** dalam satu transaksi, lock baris homepage_sections; validasi revision milik section dan seluruh schema/rujukannya; ubah snapshot lama menjadi Archived; ubah revisi baru menjadi Published beserta published_by/published_at; lalu ganti published_revision_id. Bila transaksi gagal, pointer lama tetap aktif.
5. **Pemulihan:** Super Admin memilih revision Archived, sistem menyalin snapshot itu menjadi revision Draft baru, lalu menerbitkannya melalui transaksi yang sama. Riwayat lama tidak ditimpa.
6. **Audit:** simpan aktor, waktu, section, revision lama/baru, dan aksi dalam content_revisions/activity_logs.

## Validasi dan batas
Server memvalidasi field wajib/nullable sesuai section_key, panjang teks, URL/anchor allowlist, media berstatus approved/public, jumlah tampil dalam rentang yang disetujui, key tetap, serta referensi konten berstatus Published. Tidak ada HTML/CSS/JS bebas. JSON dipakai hanya sebagai snapshot field terstruktur dengan schema per key.

Statistics section hanya dapat dipublikasikan dengan nilai, sumber, as_of_date, verified_at, dan verified_by lengkap. Tanpa itu section tetap nonaktif/tidak menampilkan angka.

## Model data konseptual
- homepage_sections: id, section_key unique fixed, published_revision_id nullable FK ke content_revisions, created_at, updated_at.
- homepage_revision_media: content_revision_id dan media_id memiliki foreign key; usage_key unik per revision agar referensi media dan histori snapshot tetap terjaga.
- content_revisions: content_type/content_id allowlist, revision_number, snapshot, status (lima status final), created_by, published_by nullable until published, published_at nullable until published, timestamps.
- published_revision_id memastikan pembacaan aktif tunggal per section. content_revisions target section memakai polymorphic allowlist tanpa FK universal; pointer snapshot aktif memakai FK langsung dan validasi backend memastikan revision milik section tersebut.
- Referensi file pada snapshot dipetakan ke homepage_revision_media sehingga media memiliki foreign key langsung dan tetap terkait ke revision yang menyimpannya.
- Tidak membuat tabel homepage_versions terpisah.

Field final dan constraint schema ditinjau pada Prompt 03; dokumen ini menetapkan pola konseptual.

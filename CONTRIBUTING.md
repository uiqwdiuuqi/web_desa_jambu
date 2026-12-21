# Panduan Kontribusi

Terima kasih telah berkontribusi pada Portal Digital Desa Jambu. Panduan ini membantu anggota tim menyiapkan perubahan yang aman, teruji, dan selaras dengan kebutuhan proyek. Rekomendasi dalam panduan ini bukan bukti bahwa aturan GitHub atau pemeriksaan otomatis telah diberlakukan.

## 1. Tujuan dan ruang lingkup

Portal Digital Desa Jambu adalah satu aplikasi Laravel yang menyediakan informasi publik dan dashboard administrasi bagi petugas desa. Kontribusi dapat mencakup kode aplikasi, pengujian, antarmuka, dan dokumentasi.

Lihat [README](README.md) untuk gambaran proyek dan status modul saat ini. Beberapa kebutuhan masih berupa rancangan atau roadmap; keberadaannya di dokumentasi tidak berarti fitur tersebut telah diimplementasikan atau disetujui untuk dikerjakan.

## 2. Prinsip kontribusi

- Pastikan perubahan sesuai kebutuhan dan proses resmi Desa Jambu.
- Jaga keamanan aplikasi, hak akses, dan integritas data.
- Jangan menambahkan fitur di luar cakupan yang disepakati.
- Tambahkan dependensi, tabel, migration, atau struktur baru hanya bila ada alasan teknis yang jelas dan dampaknya sudah ditinjau.
- Selaraskan dokumentasi saat perubahan memengaruhi keputusan, alur kerja, atau implementasi.
- Jangan menganggap rancangan atau skenario uji sebagai bukti implementasi maupun hasil tes.

## 3. Persyaratan lingkungan

Gunakan manifest proyek sebagai acuan:

- PHP sesuai constraint `^8.3` di `composer.json`.
- Composer untuk mengelola dependensi PHP.
- Laravel sesuai dependency proyek, yaitu `^13.17`.
- Node.js dan npm untuk aset frontend. Proyek tidak menetapkan versi minimum khusus Node.js/npm; gunakan versi yang kompatibel dengan dependensi di `package.json`.
- MySQL/MariaDB merupakan target database aplikasi. `.env.example` menggunakan SQLite sebagai konfigurasi awal; driver dan skema lain tidak otomatis dianggap tervalidasi.
- Ekstensi PHP yang dibutuhkan Composer dan driver database yang dipilih. Untuk PHPUnit, aktifkan ekstensi PDO SQLite (`pdo_sqlite`) karena pengujian memakai SQLite in-memory.

## 4. Persiapan proyek lokal

Ikuti petunjuk instalasi di [README](README.md). Secara umum:

1. Clone repository dan masuk ke direktori proyek.
2. Jalankan `composer install` dan `npm install`.
3. Salin `.env.example` menjadi `.env` lokal. Jangan memakai atau meminta file `.env` milik orang lain.
4. Siapkan database lokal yang memang ditujukan untuk pengembangan. Jika memakai MySQL/MariaDB, buat databasenya dan periksa konfigurasi koneksi lokal sebelum menjalankan perintah Artisan. Jika memakai SQLite, file database lokal tidak otomatis tersedia hanya dengan clone.
5. Jalankan `php artisan migrate` hanya setelah memastikan koneksi mengarah ke database lokal yang benar. Jangan jalankan migration terhadap database produksi atau database bersama tanpa persetujuan dan prosedur yang sesuai.
6. Jika role belum tersedia, jalankan `php artisan db:seed` pada database lokal. Seeder proyek menyiapkan role sistem, bukan akun pengguna atau konten desa.
7. Setelah role tersedia, buat Super Admin pertama menggunakan `php artisan app:bootstrap-super-admin`. Command ini bukan alat reset akun; password harus minimal 12 karakter.

`composer.json` juga memiliki script `setup`. **Jangan menjalankan `composer run setup` secara otomatis sebelum memeriksa environment dan target database**: script tersebut menjalankan `php artisan migrate --force`. Script itu juga tidak menjalankan seeder role atau bootstrap akun Super Admin. Perintah setup dan migration hanya boleh diarahkan ke lingkungan lokal yang sudah diperiksa.

## 5. Struktur dan standar pengembangan

Ikuti struktur dan pola yang sudah digunakan proyek; jangan menambahkan arsitektur baru hanya demi keseragaman abstrak.

- **Controller** di `app/Http/Controllers/` menangani alur HTTP.
- **Form Request** di `app/Http/Requests/` menjadi tempat validasi request bila pola itu sesuai dengan modul.
- **Middleware** mengatur pemeriksaan umum pada request, termasuk autentikasi dan role pada route.
- **Model** di `app/Models/` merepresentasikan data dan relasinya.
- **Policy** di `app/Policies/` memeriksa kewenangan atas tindakan dan objek.
- **Service** di `app/Services/` digunakan mengikuti pola workflow dan aturan domain yang sudah ada; tidak setiap perubahan memerlukan service baru.
- **Enum** di `app/Enums/` digunakan untuk nilai tetap seperti status publikasi bila sesuai pola yang ada.
- **Feature Test** berada di `tests/Feature/` untuk menguji alur aplikasi dan batas akses. **Unit Test** berada di `tests/Unit/` untuk perilaku unit yang lebih terfokus.

Gunakan `.editorconfig` dan Laravel Pint untuk menjaga format. Ikuti implementasi terdekat di modul sejenis sebelum memperkenalkan pola berbeda.

## 6. Pembagian Tugas dan Tanggung Jawab Tim

Backend Development dan Frontend Development adalah dua bagian kerja dalam satu aplikasi Portal Digital Desa Jambu. Pembagian tanggung jawab membantu koordinasi, bukan pemisahan repository atau pembuatan aplikasi terpisah. Daftar berikut menjelaskan tanggung jawab tim dan tidak menyatakan bahwa seluruh modul terkait sudah selesai diimplementasikan.

### Backend Development

Backend bertanggung jawab atas:

- Database dan migration.
- Model dan relasi.
- Controller dan Service.
- Form Request dan validasi server.
- Authentication dan authorization.
- Role Super Admin, Administrator, dan Editor.
- Middleware dan Policy.
- Workflow seluruh modul.
- Pengolahan dan penyimpanan file.
- Integrasi data aplikasi.
- Feature Test dan Unit Test.
- Keamanan dan perlindungan data.

### Frontend Development

Frontend bertanggung jawab atas:

- Halaman publik desa.
- Dashboard admin.
- Layout dan navigasi.
- Komponen Blade.
- Tailwind CSS dan Alpine.js.
- Formulir dan interaksi pengguna.
- Tabel, modal, notifikasi, dan komponen UI.
- Responsive design.
- Tampilan modul berita, pengumuman, agenda, galeri, dan pelayanan.
- Konsistensi desain dan aksesibilitas.

### Koordinasi dan batas tanggung jawab

- Kedua bagian bekerja di repository dan aplikasi Laravel yang sama; jangan membuat repository Backend/Frontend terpisah atau aplikasi Laravel kedua.
- Frontend bertanggung jawab atas tampilan dan interaksi pengguna, menggunakan struktur Blade yang tersedia di `resources/views/` atau struktur yang disepakati bersama Backend.
- Backend bertanggung jawab atas validasi server, route, kontrak data, keamanan, dan otorisasi. Kebutuhan Frontend yang memengaruhi bagian tersebut harus dikoordinasikan dengan Backend; Frontend tidak boleh melewati atau menghilangkan pemeriksaan otorisasi backend.
- Perubahan nama field, struktur data, route, endpoint, atau format respons harus dikomunikasikan dan disepakati sebelum diimplementasikan.
- Perubahan antarmuka dan backend yang saling bergantung harus dikoordinasikan sebelum digabungkan. Hindari konflik perubahan pada file Blade dan route dengan menyepakati file serta kontrak yang terdampak lebih dahulu.
- Frontend tidak mengubah database tanpa koordinasi dan persetujuan Backend. Backend juga mengoordinasikan perubahan struktur UI yang berdampak pada konsistensi desain.
- Kedua bagian memperbarui dokumentasi bila perubahan memengaruhi sistem, keputusan, workflow, atau kontrak antarmuka.
- Jangan menambahkan framework frontend baru tanpa persetujuan tim.

## 7. Workflow Git

Langkah berikut adalah rekomendasi kerja tim, bukan aturan otomatis yang telah dikonfigurasi GitHub. Sebelum memulai, periksa perubahan lokal:

```bash
git status --short
```

Jika ada perubahan lokal, amankan dan pahami perubahan tersebut sebelum berpindah branch atau melakukan pull; jangan menimpa pekerjaan orang lain. Setelah itu, perbarui branch utama dan buat branch kerja:

```bash
git switch main
git pull --ff-only origin main
git switch -c feat/nama-fitur
```

Gunakan branch terpisah dan hindari bekerja langsung pada `main`. Contoh pola nama yang direkomendasikan:

- `feat/nama-fitur`
- `fix/nama-perbaikan`
- `docs/nama-dokumentasi`

Contoh branch berdasarkan pembagian tugas tim:

**Backend**

- `backend/feat-news-workflow`
- `backend/fix-editor-authorization`

**Frontend**

- `frontend/feat-public-homepage`
- `frontend/fix-mobile-navigation`

Pola branch Backend/Frontend ini juga merupakan rekomendasi tim, bukan aturan otomatis GitHub.

Sebelum commit, periksa status dan stage hanya file yang memang akan dikirim:

```bash
git status --short
git add path/ke/file-yang-diubah
git diff --cached
```

Jangan menggunakan `git add .` tanpa meninjau seluruh file. Periksa kembali bahwa `.env`, database lokal, kredensial, dan data privat tidak ikut di-stage. Setelah commit, push branch kerja masing-masing ke remote.

Belum ditemukan konfigurasi workflow GitHub Actions di repository. Status branch protection dan pemeriksaan wajib GitHub tidak dapat dipastikan dari file proyek ini.

## 8. Format commit

Gunakan pesan singkat yang menjelaskan perubahan. Contoh:

```text
feat: add public news listing
fix: correct editor authorization
docs: update project documentation
test: add gallery authorization tests
feat(backend): add news workflow
feat(frontend): improve admin dashboard
fix(backend): correct editor authorization
fix(frontend): fix mobile navigation
```

Awalan seperti `feat`, `fix`, `docs`, dan `test`, termasuk penanda `(backend)` atau `(frontend)`, adalah konvensi yang direkomendasikan tim, bukan validasi otomatis. Hindari pesan umum seperti `update` atau `perbaikan`.

## 9. Pull Request

Pull Request ke `main` direkomendasikan agar perubahan dapat ditinjau sebelum digabungkan. Cantumkan:

- Tujuan dan ringkasan implementasi.
- File atau modul yang terdampak.
- Perintah pengujian/pemeriksaan yang benar-benar dijalankan beserta hasilnya.
- Dampak terhadap database dan migration.
- Dampak terhadap keamanan, role, dan hak akses.
- Screenshot bila perubahan antarmuka relevan.

Review sebelum merge merupakan rekomendasi kerja tim. Repository ini tidak membuktikan bahwa persetujuan Pull Request wajib atau branch protection telah aktif. Jangan menyatakan pemeriksaan CI telah lulus bila tidak dijalankan atau tidak tersedia.

## 10. Pengujian dan pemeriksaan

Jalankan pemeriksaan yang relevan dengan perubahan:

```bash
php artisan test
vendor/bin/pint --test
npm run build
```

- `php artisan test` menjalankan Feature dan Unit Test melalui PHPUnit.
- `vendor/bin/pint --test` memeriksa format kode PHP tanpa menerapkan perubahan format.
- `npm run build` membangun aset frontend melalui Vite.

Test PHPUnit menggunakan SQLite in-memory sesuai `phpunit.xml`, sehingga membutuhkan `pdo_sqlite`, meskipun database pengembangan aplikasi menggunakan MySQL/MariaDB. Tidak semua skenario otorisasi pada [docs/16-authorization-test-cases.md](docs/16-authorization-test-cases.md) telah terbukti memiliki test. Laporkan hanya pemeriksaan yang benar-benar dijalankan; jangan menganggap test lulus hanya karena file test tersedia.

## 11. Perubahan database dan dokumentasi

- Sertakan alasan dan ruang lingkup yang jelas untuk setiap migration.
- Sertakan atau perbarui pengujian yang relevan dengan perubahan skema.
- Jangan mengubah, menghapus, atau mengisi data produksi melalui kontribusi lokal.
- Keberadaan file migration tidak membuktikan bahwa migration telah diterapkan pada database runtime.
- Selaraskan dokumentasi terkait saat ada perubahan keputusan, workflow, kebutuhan, atau struktur database.
- Sebelum menjalankan perintah database, pastikan targetnya lokal dan bukan produksi atau database bersama.

## 12. Keamanan dan perlindungan data

- Jangan commit `.env`, password, token, API key, kredensial, atau file konfigurasi privat.
- Jangan commit database lokal atau dokumen privat.
- Jangan memasukkan data pribadi warga tanpa dasar dan persetujuan yang sesuai.
- Jangan menggunakan data desa fiktif sebagai informasi resmi. Data uji harus jelas bersifat sintetis dan tidak boleh dipublikasikan sebagai data desa.
- Jangan melewati pemeriksaan otorisasi backend demi membuat UI tampak berfungsi.
- Editor tidak boleh mendapat kewenangan untuk menerbitkan konten secara mandiri.
- Verifikasi hak akses berdasarkan route, middleware, policy, dan service yang benar-benar berlaku pada modul terkait; jangan mengandalkan kontrol UI saja.
- Periksa file yang di-stage sebelum commit. `.gitignore` membantu mengecualikan file lokal, tetapi bukan pengganti pemeriksaan tersebut.

## 13. Pelaporan bug dan usulan fitur

Gunakan format berikut saat melaporkan masalah atau mengusulkan perubahan:

- **Judul**
- **Deskripsi**
- **Langkah reproduksi**
- **Hasil yang diharapkan**
- **Hasil aktual**
- **Lingkungan pengujian**
- **Bukti pendukung**, bila ada

Untuk usulan fitur, jelaskan kebutuhan yang ingin dipenuhi dan dampaknya terhadap data, akses, serta dokumentasi. Jangan sertakan kredensial, data pribadi, atau dokumen internal dalam laporan. Format ini merupakan rekomendasi; template issue khusus belum ditemukan di repository.

## 14. Referensi dokumentasi

- [README proyek](README.md) — instalasi, teknologi, struktur, pengujian, dan status modul.
- [Gambaran proyek](docs/01-project-overview.md) dan [kebutuhan pengguna](docs/02-user-requirements.md) — tujuan serta cakupan kebutuhan.
- [Role dan hak akses](docs/05-user-roles-permissions.md), [workflow konten](docs/11-content-workflow-final.md), dan [kasus uji otorisasi](docs/16-authorization-test-cases.md).
- [Perencanaan database](docs/07-database-planning.md), [arsitektur sistem](docs/10-system-architecture.md), [keputusan database](docs/14-database-decisions.md), dan [keputusan final](docs/15-final-decisions.md).
- [Tata kelola data](docs/12-data-governance.md), [rancangan keamanan](docs/13-security-design.md), dan [Homepage Content Management](docs/17-homepage-content-management.md).

Dokumen kebutuhan, roadmap, dan desain adalah referensi keputusan proyek; dokumen tersebut tidak dengan sendirinya membuktikan bahwa seluruh fitur atau aturan sudah diterapkan.

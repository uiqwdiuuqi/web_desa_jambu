# Portal Digital Desa Jambu

**Sistem Informasi dan Pelayanan Digital Desa Jambu**

Portal Digital Desa Jambu merupakan aplikasi berbasis web yang dikembangkan untuk mendukung penyampaian informasi dan pengelolaan konten Pemerintah Desa Jambu, Kecamatan Burneh, Kabupaten Bangkalan, Jawa Timur.

Aplikasi ini dirancang sebagai pusat informasi digital bagi masyarakat, sekaligus menyediakan dashboard administrasi untuk membantu petugas desa mengelola informasi secara terstruktur.

---

## Daftar Isi

1. [Tentang Proyek](#tentang-proyek)
2. [Tujuan Pengembangan](#tujuan-pengembangan)
3. [Fitur dan Modul](#fitur-dan-modul)
4. [Teknologi](#teknologi)
5. [Hak Akses Pengguna](#hak-akses-pengguna)
6. [Persyaratan Sistem](#persyaratan-sistem)
7. [Instalasi Lokal](#instalasi-lokal)
8. [Struktur Proyek](#struktur-proyek)
9. [Menjalankan Pengujian](#menjalankan-pengujian)
10. [Panduan Kolaborasi](#panduan-kolaborasi)
11. [Keamanan dan Pengelolaan Data](#keamanan-dan-pengelolaan-data)
12. [Dokumentasi Proyek](#dokumentasi-proyek)

---

## Tentang Proyek

Portal Digital Desa Jambu dikembangkan untuk membantu pemerintah desa menyediakan informasi yang lebih mudah diakses masyarakat.

Sistem ini menggunakan satu aplikasi Laravel yang mencakup halaman publik dan dashboard administrasi. Pengelolaan konten dilakukan berdasarkan pembagian hak akses pengguna.

Proyek ini menggunakan pendekatan pengembangan bertahap. Beberapa modul telah memiliki implementasi, sementara modul lainnya masih memerlukan penyelesaian dan pengembangan lanjutan.

## Tujuan Pengembangan

- Menyediakan pusat informasi digital Desa Jambu.
- Mempermudah penyampaian berita, pengumuman, dan agenda kegiatan desa.
- Menyediakan informasi pelayanan desa yang dapat diakses masyarakat.
- Membantu petugas desa mengelola dan memperbarui konten.
- Menerapkan pengelolaan sistem berdasarkan hak akses pengguna.
- Mendukung digitalisasi informasi desa dan penyediaan informasi pelayanan.

## Fitur dan Modul

Berikut cakupan modul dalam pengembangan Portal Digital Desa Jambu.

| Modul | Kondisi implementasi |
|---|---|
| Autentikasi dan Manajemen Pengguna | Implementasi inti tersedia |
| Role dan Hak Akses | Implementasi inti tersedia pada route/modul yang ada |
| Berita | Terimplementasi sebagian |
| Pengumuman | Alur inti tersedia; kelengkapan menyeluruh belum diverifikasi |
| Agenda | Alur inti tersedia; kelengkapan menyeluruh belum diverifikasi |
| Pelayanan | Alur informasi inti tersedia; kelengkapan menyeluruh belum diverifikasi |
| Galeri | Terimplementasi sebagian |
| Homepage Management | Terimplementasi sebagian |

**Catatan mengenai cakupan fitur:**

- Berita masih memerlukan penyelesaian halaman daftar berita publik.
- Galeri masih memerlukan penyelesaian endpoint dan akses halaman pengelola maupun publik.
- Homepage Management belum menyediakan pengelolaan seluruh section melalui dashboard. Renderer homepage saat ini baru menggunakan konfigurasi section galeri; section lain belum terbukti dikelola melalui dashboard.
- Pengumuman, agenda, dan pelayanan memiliki route/alur inti publik dan admin, tetapi status tersebut bukan klaim bahwa semua kebutuhan atau alur produksinya sudah terpenuhi.
- Login, pengelolaan akun/role, serta alur konten yang memiliki route tersedia di source code. Audit ini tidak menjalankan tes atau memverifikasi kesiapan produksi.
- Modul pelayanan pada cakupan MVP berfungsi menyediakan informasi dan dokumen yang dapat diunduh apabila tersedia. Sistem belum mencakup pengajuan layanan secara daring.

Status di atas merupakan ringkasan berdasarkan pemeriksaan source code dan dokumentasi, bukan pernyataan bahwa seluruh alur telah lulus pengujian pada lingkungan produksi.

## Teknologi

Teknologi utama yang digunakan dalam proyek:

| Teknologi | Versi atau ketentuan |
|---|---|
| PHP | `^8.3` |
| Laravel Framework | `^13.17` |
| Composer | 2.x |
| Node.js | 24.x pada lingkungan audit |
| npm | 11.x pada lingkungan audit |
| Tailwind CSS | 4.x |
| Alpine.js | 3.x |
| Vite | 8.x |
| Database target | MySQL/MariaDB |
| Template Engine | Blade |

Versi paket yang terpasang pada saat audit antara lain Laravel Framework 13.47.0, Tailwind CSS 4.3.5, Alpine.js 3.17.6, dan Vite 8.4.4.

Versi runtime dan paket dapat berbeda pada komputer masing-masing anggota. Gunakan file `composer.json` dan `package.json` sebagai acuan dependensi proyek.

## Hak Akses Pengguna

Sistem menerapkan tiga role utama.

### Super Admin

- Memiliki kewenangan tertinggi dalam sistem.
- Mengelola akun pengguna dan penetapan role.
- Memiliki akses tertinggi pada modul administrasi yang saat ini memiliki route.
- Pengelolaan pengaturan global, keamanan, dan Homepage Management melalui dashboard belum terbukti tersedia.

### Administrator

- Mengelola operasional konten sesuai kewenangannya.
- Melakukan pemeriksaan dan publikasi konten.
- Pengelolaan penugasan Editor merupakan rancangan/dukungan logika aplikasi; route atau antarmuka untuk mengelola penugasan belum terverifikasi.

### Editor

- Membuat dan mengelola draf konten yang didukung oleh route, sesuai kepemilikan atau penugasan.
- Mengirimkan konten untuk proses pemeriksaan.
- Melakukan perbaikan berdasarkan hasil peninjauan.
- Tidak memiliki kewenangan menerbitkan konten secara mandiri.

Satu akun dapat memiliki lebih dari satu role aktif. Kombinasi role tidak memberikan kewenangan yang melampaui Super Admin. Uraian ini membedakan role yang dirancang dari fungsi yang telah tersedia melalui route; keberadaan model atau service saja tidak membuktikan tersedianya antarmuka pengelolaan.

## Persyaratan Sistem

### Persyaratan aplikasi

- PHP yang memenuhi persyaratan `composer.json`.
- Composer.
- Node.js dan npm untuk aset frontend.
- MySQL atau MariaDB untuk konfigurasi database target.
- Ekstensi PHP yang dibutuhkan dependensi dan driver database yang dipilih.

Pengujian PHPUnit menggunakan SQLite in-memory sesuai `phpunit.xml`, sehingga ekstensi PDO SQLite (`pdo_sqlite`) diperlukan untuk menjalankan tes, termasuk saat database pengembangan menggunakan MySQL/MariaDB.

### Alat bantu pengembangan (opsional)

- Git untuk clone repository dan kolaborasi.
- Web browser untuk mengakses aplikasi.
- Visual Studio Code atau editor kode lainnya.

## Instalasi Lokal

### 1. Clone repository

```bash
git clone https://github.com/uiqwdiuuqi/web_desa_jambu.git
```

Masuk ke direktori proyek:

```bash
cd web_desa_jambu
```

### 2. Instal dependensi PHP

```bash
composer install
```

### 3. Siapkan file environment

Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Linux/macOS:

```bash
cp .env.example .env
```

Jangan menggunakan file `.env` milik anggota lain. Setiap anggota harus memiliki konfigurasi lokal sendiri.

### 4. Konfigurasi database

Untuk konfigurasi MySQL/MariaDB, buat database lokal terlebih dahulu, kemudian sesuaikan bagian database pada `.env`.

Contoh:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=desa_jambu
DB_USERNAME=root
DB_PASSWORD=
```

Sesuaikan nama database, username, dan password dengan lingkungan masing-masing.

**Catatan:** `.env.example` proyek saat ini menggunakan SQLite sebagai default. MySQL/MariaDB merupakan target database yang ditetapkan dalam dokumentasi proyek. Jangan menganggap seluruh driver database lain yang tersedia dalam konfigurasi Laravel sudah divalidasi untuk skema proyek.

File database SQLite lokal tidak disertakan dalam repository dan tidak otomatis dibuat hanya dengan melakukan clone. Jika memilih SQLite untuk menjalankan aplikasi lokal, buat file database yang diperlukan sebelum migrasi. Langkah instalasi di bawah ini menggunakan konfigurasi target MySQL/MariaDB.

### 5. Generate application key

```bash
php artisan key:generate
```

### 6. Jalankan migration

```bash
php artisan migrate
```

Perintah ini membuat struktur tabel berdasarkan migration proyek.

Jangan menggunakan `migrate:fresh` pada database yang berisi data penting.

### 7. Siapkan role pengguna

Jalankan seeder:

```bash
php artisan db:seed
```

Seeder utama akan menyiapkan role sistem, yaitu Super Admin, Administrator, dan Editor.

### 8. Buat akun Super Admin pertama

Setelah migration dan seeder selesai, jalankan:

```bash
php artisan app:bootstrap-super-admin
```

Ikuti instruksi interaktif pada terminal untuk mengisi nama, email, dan password akun Super Admin. Password harus minimal 12 karakter dan dikonfirmasi.

Command ini hanya untuk membuat Super Admin pertama setelah role tersedia melalui seeder. Command akan menolak jika role Super Admin sudah ditetapkan; ini bukan mekanisme reset akun atau password. Tidak ada password default. Simpan kredensial secara aman dan jangan membagikannya melalui repository.

### 9. Instal dependensi frontend

```bash
npm install
```

### 10. Jalankan aplikasi

Terminal pertama:

```bash
php artisan serve
```

Terminal kedua:

```bash
npm run dev
```

Akses aplikasi melalui browser:

```text
http://127.0.0.1:8000
```

## Struktur Proyek

Berikut direktori utama yang perlu diketahui anggota tim:

| Direktori | Fungsi |
|---|---|
| `app/` | Logika utama aplikasi |
| `app/Console/Commands/` | Command aplikasi, termasuk bootstrap Super Admin |
| `app/Enums/` | Definisi enumerasi |
| `app/Http/` | Controller, middleware, dan request |
| `app/Models/` | Model database |
| `app/Policies/` | Pengaturan otorisasi |
| `app/Services/` | Logika layanan aplikasi |
| `database/` | Migration, factory, dan seeder |
| `docs/` | Dokumentasi proyek |
| `resources/` | Blade, CSS, dan JavaScript |
| `routes/` | Definisi route |
| `storage/` | Penyimpanan internal aplikasi |
| `tests/` | Pengujian aplikasi |

## Menjalankan Pengujian

Pengujian dapat dilakukan menggunakan PHPUnit melalui Artisan:

```bash
php artisan test
```

Pemeriksaan format kode menggunakan Laravel Pint:

```bash
vendor/bin/pint --test
```

Build frontend:

```bash
npm run build
```

Jalankan pemeriksaan yang relevan setelah melakukan perubahan. Keberadaan perintah pengujian tidak berarti seluruh pengujian telah dijalankan atau dinyatakan lulus.

## Panduan Kolaborasi

Repository ini digunakan sebagai pusat kolaborasi pengembangan Portal Digital Desa Jambu. Branch `main` dan alur Pull Request di bawah merupakan rekomendasi kerja tim; status branch protection atau pemeriksaan wajib GitHub belum diverifikasi.

Untuk menjaga kestabilan kode, anggota tim diharapkan mengikuti aturan berikut.

### 1. Gunakan branch kerja

Branch utama:

```text
main
```

Branch utama digunakan untuk menyimpan versi proyek yang telah melalui pemeriksaan dan persetujuan.

Gunakan branch terpisah untuk setiap pekerjaan.

Contoh:

```bash
git status --short
git switch main
git pull --ff-only origin main
git switch -c feat/nama-modul
```

Pastikan perubahan lokal sudah disimpan atau diamankan sebelum berpindah branch atau melakukan pull.

Contoh nama branch:

- `feat/galeri`
- `feat/homepage`
- `fix/validasi-berita`
- `docs/panduan-instalasi`

### 2. Gunakan pesan commit yang jelas

Gunakan format pesan commit yang menggambarkan perubahan.

Contoh:

```bash
git status --short
git add README.md
git diff --cached
git commit -m "docs: memperbarui dokumentasi proyek"
```

Ganti `README.md` dengan path file yang memang akan di-commit. Periksa hasil staging sebelum commit dan jangan menambahkan file sensitif.

Contoh awalan commit:

- `feat:` penambahan fitur.
- `fix:` perbaikan kesalahan.
- `docs:` perubahan dokumentasi.
- `refactor:` perapian kode.
- `test:` penambahan atau perubahan pengujian.

### 3. Push branch pekerjaan

```bash
git push -u origin nama-branch
```

### 4. Ajukan Pull Request

Setelah perubahan dikirim ke GitHub:

1. Buka repository.
2. Pilih menu Pull Requests.
3. Buat Pull Request menuju branch `main`.
4. Jelaskan tujuan dan perubahan yang dilakukan.
5. Sertakan hasil pemeriksaan atau pengujian.
6. Tunggu review dan persetujuan sebelum merge.

Hindari melakukan perubahan langsung pada `main` dan jangan melakukan force push ke branch utama.

### 5. Koordinasi perubahan

Setiap anggota tim perlu berkoordinasi sebelum melakukan perubahan yang berdampak pada:

- Struktur database dan migration.
- Autentikasi dan hak akses.
- Workflow publikasi konten.
- Struktur direktori utama.
- Dependensi dan konfigurasi proyek.

## Keamanan dan Pengelolaan Data

Seluruh anggota tim wajib memperhatikan keamanan proyek.

- Jangan mengunggah `.env`.
- Jangan membagikan password, token, atau kredensial pribadi.
- Jangan mengunggah database lokal yang berisi data sensitif.
- Jangan mengunggah dokumen privat ke direktori publik.
- Gunakan `.env.example` sebagai acuan konfigurasi.
- Periksa perubahan sebelum melakukan commit.
- Jangan menjalankan perintah penghapusan database tanpa memahami dampaknya.
- Gunakan mekanisme penyimpanan privat untuk dokumen yang belum dipublikasikan.

## Dokumentasi Proyek

Dokumentasi perencanaan, keputusan teknis, dan rancangan sistem tersedia di direktori `docs/`.

| Dokumen | Keterangan |
|---|---|
| [01 - Project Overview](docs/01-project-overview.md) | Gambaran umum proyek |
| [02 - User Requirements](docs/02-user-requirements.md) | Kebutuhan pengguna |
| [03 - Functional Requirements](docs/03-functional-requirements.md) | Kebutuhan fungsional |
| [04 - Non-Functional Requirements](docs/04-non-functional-requirements.md) | Kebutuhan nonfungsional |
| [05 - User Roles & Permissions](docs/05-user-roles-permissions.md) | Role dan hak akses |
| [06 - System Workflow](docs/06-system-workflow.md) | Alur kerja sistem |
| [07 - Database Planning](docs/07-database-planning.md) | Perencanaan database |
| [08 - Feature Roadmap](docs/08-feature-roadmap.md) | Peta jalan pengembangan |
| [09 - Village Data Requirements](docs/09-village-data-requirements.md) | Kebutuhan data desa |
| [10 - System Architecture](docs/10-system-architecture.md) | Arsitektur sistem |
| [11 - Content Workflow](docs/11-content-workflow-final.md) | Alur kerja konten |
| [12 - Data Governance](docs/12-data-governance.md) | Tata kelola data |
| [13 - Security Design](docs/13-security-design.md) | Rancangan keamanan |
| [14 - Database Decisions](docs/14-database-decisions.md) | Keputusan database |
| [15 - Final Decisions](docs/15-final-decisions.md) | Keputusan akhir proyek |
| [16 - Authorization Test Cases](docs/16-authorization-test-cases.md) | Skenario pengujian otorisasi |
| [17 - Homepage Content Management](docs/17-homepage-content-management.md) | Pengelolaan konten homepage |

Dokumen tersebut merupakan referensi perencanaan dan keputusan proyek. Jika terdapat perbedaan antara dokumentasi lama dan implementasi aktual, lakukan pemeriksaan serta pembaruan dokumentasi sebelum menjadikannya acuan pengembangan.

**Catatan penyelarasan:** [07 - Database Planning](docs/07-database-planning.md) dan [15 - Final Decisions](docs/15-final-decisions.md) memuat pernyataan bahwa migration belum dibuat. File migration proyek kini tersedia di `database/migrations/`, sehingga bagian tersebut perlu diselaraskan. Isi dokumentasi lain tetap merupakan rancangan atau keputusan dan tidak dengan sendirinya membuktikan implementasi fitur.

---

## Kontribusi

Kontribusi dan kerja sama seluruh anggota tim sangat diperlukan untuk mengembangkan Portal Digital Desa Jambu.

Setiap perubahan diharapkan mengikuti struktur proyek, aturan keamanan, standar kode, dan alur kolaborasi yang telah ditetapkan.

---

**Portal Digital Desa Jambu**

*Pusat informasi digital untuk mendukung keterbukaan informasi dan digitalisasi Desa Jambu.*

Repository: https://github.com/uiqwdiuuqi/web_desa_jambu

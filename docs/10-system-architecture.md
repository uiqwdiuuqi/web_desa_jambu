# Rancangan Arsitektur Sistem Final

## Bentuk aplikasi
Satu project Laravel server-rendered. Website publik dan dashboard berbagi aplikasi serta basis data yang sama. Publik tidak memerlukan login. Dashboard menggunakan autentikasi pada prefix /admin dan layout tersendiri.

## Stack
- Laravel 13 dan PHP.
- Blade Template, Tailwind CSS 4, Alpine.js, dan Vite.
- MySQL/MariaDB.
- Tidak memakai React, Vue, atau Livewire pada MVP.

**Kondisi toolchain yang diverifikasi:** Laravel Framework 13.47.0; PHP CLI 8.6.0; Composer 2.11.4; Node.js 24.21.0; npm 11.19.0. Composer platform check, npm build, dan migrasi bawaan berhasil. MariaDB client 10.4.32 terpasang, tetapi server database tidak berhasil di-query saat audit (localhost connection error 10013), sehingga versi server belum diverifikasi.

## Area dan alur aplikasi
- Route publik menampilkan konten berstatus Published saja.
- Route /admin memerlukan autentikasi akun aktif.
- Authorization diterapkan di backend dengan Laravel Policies/Gates; role tetap Super Admin, Administrator, Editor, serta multi-role melalui user_roles.
- Izin gabungan tidak pernah memberi kewenangan Super Admin kecuali role Super Admin benar-benar ditugaskan. Objek, tugas, status akun, dan perlindungan Super Admin diperiksa tersendiri.
- Administrator dapat meninjau/menerbitkan konten Editor serta menerbitkan konten operasionalnya sendiri dengan activity log. Super Admin dapat menerbitkan konten sendiri dengan activity log.
- Homepage Management global hanya untuk Super Admin; section memakai key tetap, konfigurasi tervalidasi, snapshot draft/publikasi, dan pemulihan versi. Layout tetap kode Blade.
- Controller menangani HTTP; Form Request memvalidasi; Policies/Gates memeriksa izin; Services digunakan bila aturan lintas modul memang perlu; Blade meng-escape output.

## Diagram konteks
```mermaid
flowchart LR
  Visitor[Pengunjung/warga tanpa login] -->|HTTPS| Public[Website publik Blade]
  Staff[Petugas berwenang] -->|HTTPS + autentikasi| Admin[Dashboard /admin]
  Public --> App[Aturan aplikasi, validasi, otorisasi]
  Admin --> App
  App --> DB[(MySQL/MariaDB)]
  App --> Storage[(Penyimpanan media)]
  App --> Audit[Activity log terbatas]
```

## Keputusan operasional yang masih perlu ditetapkan
Pemilik akun Super Admin/Administrator, pemulihan akses, hosting/domain, backup dan retensi, timeout sesi, batas unggahan, dan rincian snapshot homepage ditetapkan sebelum implementasi/rilis.

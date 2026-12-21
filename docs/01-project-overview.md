# Gambaran Proyek — Portal Digital Desa Jambu

**Status:** analisis kebutuhan awal untuk ditinjau  
**Pemilik informasi:** Pemerintah Desa Jambu  
**Cakupan dokumen:** kebutuhan, peran, alur, arsitektur, dan rencana data; belum merupakan persetujuan skema final.

## Tujuan
Menyediakan pusat informasi digital yang mudah diakses masyarakat Desa Jambu maupun pengunjung umum. Petugas berwenang dapat mengelola dan memperbarui konten melalui dashboard dalam aplikasi Laravel yang sama.

## Identitas
- Desa Jambu, Kecamatan Burneh, Kabupaten Bangkalan, Provinsi Jawa Timur, Indonesia.
- Nama aplikasi: Portal Digital Desa Jambu.
- Data spesifik desa yang belum diverifikasi ditandai [MEMBUTUHKAN DATA RESMI DESA].

## Keputusan kebutuhan
1. Halaman informasi publik dapat diakses tanpa login.
2. Pelayanan MVP hanya berupa informasi dan unduhan formulir resmi jika tersedia; warga mengurus langsung. Tidak menerima permohonan atau dokumen warga.
3. Website publik dan dashboard berada dalam satu project Laravel. Dashboard menggunakan prefix /admin, layout terpisah, autentikasi, dan basis data yang sama.
4. Konten publik hanya menampilkan versi yang telah diterbitkan.
5. Tidak ada statistik, profil, jadwal, tarif, kontak, atau potensi desa rekaan.
6. Role tetap: Super Admin, Administrator, Editor. Multi-role didukung; Super Admin adalah otoritas tertinggi.

## Cakupan MVP yang dianalisis
Beranda dan Homepage Management section tetap; profil dan pemerintahan; berita; pengumuman; agenda; galeri; informasi pelayanan; informasi pembangunan sebagai publikasi terverifikasi; potensi dan UMKM bila data nyata tersedia; kontak; dashboard, autentikasi, multi-role, manajemen konten/media, tugas editor, pengaturan yang aman, dan log aktivitas.

## Di luar tahap pertama
Pengajuan surat online, akun warga, pelacakan, tanda tangan elektronik, pembayaran, aspirasi/pengaduan digital, direktori fasilitas umum, dan integrasi sistem lain. Rencana ini tidak mengesahkan fitur masa depan untuk dibangun sekarang.

## Kondisi awal
Project Laravel telah dijalankan. Pemeriksaan yang dilaporkan: Laravel 13.47.0, PHP CLI 8.6.0, Composer platform requirements berhasil, Vite production build berhasil, dan migrasi bawaan telah berjalan. MariaDB terlihat melayani query sesi; versi server belum diverifikasi. Ini catatan keadaan lingkungan, bukan syarat fitur.

## Asumsi dan pertanyaan terbuka
- Pemerintah desa belum menetapkan pemilik informasi dan petugas persetujuan.
- Domain, hosting, kebijakan backup, dan kanal kontak resmi belum disepakati.
- Teknologi MVP mengikuti Laravel 13, Blade, Tailwind CSS 4, Alpine.js, Vite, dan MySQL/MariaDB; tidak menggunakan React, Vue, atau Livewire.
- Field homepage, snapshot/pemulihan, batas media, retensi, serta penunjukan pemegang role perlu difinalkan dalam Prompt 03.

## Refinement dan keputusan terbaru
Dokumen 11–17 menjabarkan workflow, tata kelola, keamanan, skema konseptual, keputusan final, kasus otorisasi, dan Homepage Management. Statistik hanya ditampilkan bila sumber dan tanggal verifikasi tersedia; section dapat tetap nonaktif sampai data resmi disediakan.

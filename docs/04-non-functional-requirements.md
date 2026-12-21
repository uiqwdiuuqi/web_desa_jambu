# Kebutuhan Non-Fungsional

## Keamanan
- Lindungi dashboard dengan autentikasi; otorisasi diperiksa di server untuk setiap tindakan dan objek.
- Gunakan hashing password bawaan Laravel, sesi aman, logout, pembatasan percobaan login, CSRF protection, validasi server, dan pesan error publik yang tidak membocorkan stack trace.
- Blade harus meng-escape output; konten HTML kaya, jika kelak diperlukan, memerlukan sanitasi yang ditentukan.
- Gunakan ORM/query terparameterisasi; jangan membangun SQL dari input mentah.
- Validasi upload berdasarkan allowlist tipe/ukuran dan konten; nama simpanan dibuat aman. File privat tidak dapat dibuka melalui URL publik. Lindungi dokumen publik dari unggahan data pribadi/rahasia.
- Simpan rahasia di environment/config secret, bukan source control atau settings CMS. Gunakan HTTPS pada hosting produksi.
- Catat tindakan sensitif secara proporsional; log tidak boleh menyimpan password, token, cookie, atau isi data sensitif.
- Terapkan backup dan uji pemulihan sebelum rilis.

## Performa dan keandalan
- Pagination untuk daftar panjang; query dibatasi dan eager loading digunakan ketika relevan.
- Optimalkan dimensi/format gambar, gunakan lazy loading untuk gambar non-kritis, dan hindari memuat video otomatis.
- Cache hanya untuk konten publik yang aman dan dapat dibatalkan saat publikasi/perubahan.
- Ringkasan dashboard dihitung dari sumber data aktual. Tentukan target ketersediaan dan ukuran media setelah kapasitas hosting diketahui.

## Responsivitas dan aksesibilitas
- Layout diuji pada smartphone, tablet, laptop, desktop, zoom, dan orientasi.
- Semantik heading/landmark, navigasi keyboard, fokus terlihat, label kontrol, pesan validasi yang jelas, alt gambar informatif, kontras teks, dan area sentuh yang memadai.
- Hormati preferensi reduced motion; jangan jadikan warna satu-satunya penanda status.

## Kemudahan penggunaan
- Bahasa Indonesia sederhana dan konsisten.
- Navigasi ringkas, istilah layanan mengikuti istilah resmi, tampilan keadaan kosong/error membantu, teks nyaman dibaca berbagai usia.
- Informasi utama tidak memerlukan akun atau interaksi yang sulit.

## Pemeliharaan
- Ikuti struktur Laravel standar, dokumentasikan alur admin dan konfigurasi, simpan perubahan di Git, lakukan pembaruan dependensi terencana.
- Pisahkan layout publik dan admin, validasi/form request, policy/otorisasi, logika domain, dan tampilan sesuai kompleksitas nyata; hindari abstraksi yang belum dibutuhkan.
- Tentukan pemilik backup, masa retensi log/media, monitoring, dan proses pemulihan sebelum rilis.



## Refinement Prompt 02.5
Rincian autentikasi, sesi, throttle, upload, log, backup/recovery, HTTPS, dan pengelolaan rahasia dipusatkan di 13-security-design.md. Batas ukuran upload, timeout sesi, interval backup, dan retensi final memerlukan persetujuan pemilik/administrator sistem serta kapasitas hosting.

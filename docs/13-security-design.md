# Rancangan Keamanan

Persyaratan ini menjadi baseline desain, bukan klaim bahwa aplikasi telah diaudit atau aman produksi.

## Identitas dan akses
- Halaman publik tanpa login; seluruh prefix admin memerlukan akun aktif. Satu akun dapat memiliki beberapa role; izin efektif adalah gabungan policy yang diberikan. Perubahan penugasan role hanya oleh Super Admin dan dicatat.
- Terapkan role/policy server-side pada setiap tindakan dan record, termasuk akses melalui URL langsung.
- Akun individual; Super Admin menonaktifkan dengan status, mencabut sesi aktif, dan mempertahankan jejak pemilik konten serta audit; jangan menghapus akun rutin.
- Hash password dengan fasilitas Laravel; terima passphrase, minimum awal 12 karakter, tolak password umum/bocor bila mekanisme tersedia, jangan memaksa rotasi berkala kecuali ada dugaan kompromi. Kebijakan ini perlu persetujuan administrator sistem.
- Throttle login per akun dan sumber, pesan gagal tidak membocorkan keberadaan akun, pemulihan akun melalui administrator yang terverifikasi.

## Sesi, request, dan output
- Gunakan CSRF protection Laravel untuk request mutasi.
- Cookie sesi Secure, HttpOnly, SameSite yang sesuai di HTTPS; regenerasi sesi setelah login, invalidasi saat logout/nonaktifkan akun, timeout idle yang ditentukan sebelum rilis.
- Blade auto-escape; sanitasi konten HTML kaya jika kelak diizinkan.
- Gunakan validasi dan query terparameterisasi/ORM; larang input menjadi SQL mentah.
- Error publik generik tanpa stack trace, path internal, konfigurasi, atau data akun.

## File dan storage
- Validasi allowlist MIME berdasarkan isi file dan ekstensi, ukuran, nama random, dan dimensi bila gambar. Detail provisional ada di 14-database-decisions.md.
- File privat disimpan pada disk privat di luar webroot dan diunduh lewat route berotorisasi. File publik hanya setelah persetujuan serta dipindai/ditinjau.
- Terapkan akses minimum, alt text/caption, izin publikasi, pemeriksaan referensi sebelum penghapusan. Jangan izinkan SVG atau executable pada unggahan MVP.

## Audit, rahasia, backup
- Catat login sukses/gagal secara terukur dan perubahan role, konten, publikasi, media, pengaturan. Redaksi token, password, cookie, dan data sensitif.
- Rahasia hanya di environment/secret manager; .env tidak masuk Git. Rotasi jika terekspos.
- HTTPS wajib produksi; debug dimatikan.
- Backup basis data dan media terenkripsi, akses terbatas, retensi dan jadwal disetujui pemilik; uji pemulihan sebelum rilis. Jadwal/retensi final masih terbuka.



## Perlindungan Super Admin final
Semua pemeriksaan dilakukan backend. Cegah akun biasa memberi role Super Admin kepada dirinya sendiri. Super Admin terakhir tidak dapat dihapus, dinonaktifkan, atau kehilangan role. Bootstrap pertama hanya melalui Artisan command khusus tanpa kredensial default. Penonaktifan akun mencabut sesi aktif dan mempertahankan jejak audit. Pemulihan akses harus memverifikasi identitas/pemilik sistem, dilakukan terbatas, dan dicatat. Rincian uji ada di 16-authorization-test-cases.md.

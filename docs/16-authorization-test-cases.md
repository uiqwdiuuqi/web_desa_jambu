# Kasus Uji Otorisasi

Dokumen ini berisi kriteria uji otorisasi. Sebagian skenario telah memiliki cakupan test di direktori `tests/`; skenario yang belum memiliki test tetap menjadi kriteria yang perlu ditinjau. Keberadaan beberapa test tidak berarti seluruh skenario dalam dokumen ini telah diuji.

| ID | Kondisi | Hasil yang diharapkan |
|---|---|---|
| AUTH-01 | Pengunjung membuka halaman publik tanpa login | Konten terbit tampil; draf/revisi tidak terakses |
| AUTH-02 | Pengunjung membuka /admin | Diarahkan ke login atau ditolak |
| AUTH-03 | Editor membuka endpoint kelola role/pengguna | 403; tidak ada perubahan data |
| AUTH-04 | Editor mengubah draf miliknya | Diizinkan hanya untuk modul/tugas yang diberikan |
| AUTH-05 | Editor mengubah draf editor lain tanpa tugas | 403 |
| AUTH-06 | Editor mengirim draf untuk review | Status menjadi Pending Review dan aktor/waktu tercatat |
| AUTH-07 | Editor mencoba publish lewat UI atau request langsung | Ditolak server-side |
| AUTH-08 | Administrator mengubah draf/editor task | Diizinkan; perubahan/tugas tercatat |
| AUTH-09 | Administrator menyetujui dan menerbitkan konten Editor | Diizinkan; versi publik berubah dan audit tercatat |
| AUTH-10 | Administrator mengubah konten operasional sendiri | Diizinkan sesuai modul; publikasi langsung dicatat |
| AUTH-11 | Super Admin menerbitkan konten sendiri | Diizinkan; audit tercatat |
| AUTH-12 | User memiliki Editor + Administrator | Hak gabungan Administrator berlaku, tanpa akses Super Admin |
| AUTH-13 | User mendapat Super Admin bersama role lain | Akses tertinggi Super Admin berlaku; tidak ada role di atasnya |
| AUTH-14 | Admin mencoba memberi/mencabut role atau mengubah keamanan inti | 403 |
| AUTH-15 | Super Admin memberi/mencabut role user lain | Diizinkan; before/after, pemberi dan waktu dicatat |
| AUTH-16 | Sistem mencoba menonaktifkan/menghapus Super Admin aktif terakhir | Ditolak di server |
| AUTH-17 | Super Admin terakhir mencoba mencabut role sendiri | Ditolak |
| AUTH-18 | Super Admin membuat Super Admin lain | Diizinkan; bukan lewat self-promotion user biasa |
| AUTH-19 | Akun dinonaktifkan saat masih ada sesi | Sesi dicabut/ditolak pada request berikutnya |
| AUTH-20 | Role gabungan mencoba endpoint Super Admin | Hanya diizinkan bila role Super Admin benar-benar ditugaskan |
| AUTH-21 | Editor upload tipe/ukuran file di luar kebijakan | Ditolak; file tidak dapat diakses publik |
| AUTH-22 | Pengguna mengubah URL/ID record untuk mengakses konten tanpa izin | 403/404 sesuai kebijakan, tanpa kebocoran data |
| AUTH-23 | Login gagal berulang | Throttle berlaku dan respons tidak mengungkap akun |
| AUTH-24 | Admin mengubah section homepage global | Ditolak; hanya Super Admin |

Untuk tiap kasus verifikasi tampilan UI dan request langsung. Pengujian harus memakai database uji, bukan data produksi.


| ID | Kondisi | Hasil yang diharapkan |
|---|---|---|
| AUTH-25 | Editor + Administrator mencoba pengaturan keamanan / kelola role | Hak Administrator berlaku untuk konten, tetapi tidak memperoleh hak Super Admin |
| AUTH-26 | Super Admin menyimpan draft homepage dan membuka preview | Preview hanya dapat diakses Super Admin; publik tetap menerima snapshot Published sebelumnya |
| AUTH-27 | Super Admin menerbitkan snapshot homepage baru | Snapshot aktif berganti konsisten; aktor/waktu dicatat; pemulihan snapshot sebelumnya tersedia |
| AUTH-28 | Homepage section tidak aktif atau masih draft | Tidak ditampilkan kepada pengunjung |
| AUTH-29 | Statistik tidak mempunyai sumber atau tanggal verifikasi | Nilai tidak ditampilkan; section dapat tetap nonaktif |
| AUTH-30 | User mencoba menghapus/menonaktifkan atau mencabut role Super Admin aktif terakhir | Ditolak backend dan dicatat |
| AUTH-31 | Administrator menerbitkan konten operasional sendiri / Super Admin menerbitkan konten sendiri | Diizinkan sesuai kewenangan; log menyebut tindakan publikasi langsung, bukan approval independen |
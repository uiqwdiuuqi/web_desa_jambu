# Alur Sistem

## 1. Pengunjung mencari informasi
```mermaid
flowchart TD
  A[Pengunjung membuka situs] --> B[Pilih menu atau pencarian]
  B --> C{Informasi ditemukan?}
  C -->|Ya| D[Buka halaman/detail publik]
  C -->|Belum tersedia| E[Tampilkan keadaan kosong yang jujur]
  D --> F[Konten hanya dari status terbit]
```

## 2. Warga mencari informasi pelayanan
```mermaid
flowchart TD
  A[Warga membuka informasi layanan] --> B[Pilih jenis layanan]
  B --> C[Baca persyaratan dan prosedur terverifikasi]
  C --> D{Formulir resmi tersedia?}
  D -->|Ya| E[Unduh dokumen publik]
  D -->|Tidak| F[Baca cara mengurus dan kontak resmi]
  E --> G[Warga mengurus langsung sesuai prosedur]
  F --> G
  G --> H[Pelayanan dilakukan petugas di luar website]
```

## 3. Administrator login
```mermaid
flowchart TD
  A[Buka prefix dashboard] --> B{Sudah login?}
  B -->|Tidak| C[Form login]
  C --> D{Kredensial valid dan akun aktif?}
  D -->|Tidak| E[Pesan umum dan pencatatan aman]
  D -->|Ya| F[Regenerasi sesi dan autentikasi]
  B -->|Ya| F
  F --> G{Berwenang untuk tindakan?}
  G -->|Tidak| H[Tolak akses]
  G -->|Ya| I[Dashboard sesuai hak akses]
```

## 4. Editor membuat berita
```mermaid
flowchart TD
  A[Editor login] --> B[Buat/edit berita draf]
  B --> C[Validasi field dan media]
  C --> D{Valid?}
  D -->|Tidak| B
  D -->|Ya| E[Simpan sebagai draf]
  E --> F[Editor kirim untuk tinjauan]
  F --> G[Status menunggu tinjauan]
```

## 5. Publikasi konten
```mermaid
flowchart TD
  A[Administrator membuka antrean] --> B[Periksa isi, sumber, media, dan data resmi]
  B --> C{Layak terbit?}
  C -->|Tidak| D[Kembalikan ke draf dengan catatan]
  D --> E[Editor memperbaiki dan mengirim ulang]
  E --> A
  C -->|Ya| F[Administrator menyetujui dan menerbitkan]
  F --> G[Catat aktor dan waktu]
  G --> H[Tampilkan pada situs publik]
  H --> I[Tarik atau arsipkan bila perlu]
```

## 6. Pengumuman
```mermaid
flowchart TD
  A[Editor membuat draf pengumuman] --> B[Isi tanggal/masa berlaku dan prioritas jika resmi]
  B --> C[Ajukan tinjauan]
  C --> D[Administrator memeriksa]
  D --> E{Disetujui?}
  E -->|Tidak| F[Revisi]
  F --> A
  E -->|Ya| G[Terbitkan]
  G --> H[Tarik/arsipkan saat tidak berlaku]
```

## 7. Agenda
```mermaid
flowchart TD
  A[Editor membuat draf agenda] --> B[Isi waktu, lokasi, deskripsi yang terverifikasi]
  B --> C[Ajukan tinjauan]
  C --> D[Administrator memeriksa]
  D --> E{Disetujui?}
  E -->|Tidak| F[Revisi]
  F --> A
  E -->|Ya| G[Terbitkan agenda]
  G --> H[Perbarui status setelah kegiatan]
```

## 8. Galeri
```mermaid
flowchart TD
  A[Editor memilih media] --> B[Validasi tipe, ukuran, izin, dan keterangan]
  B --> C{Lolos validasi?}
  C -->|Tidak| D[Tolak unggahan dan tampilkan alasan]
  C -->|Ya| E[Simpan media sebagai privat/draf]
  E --> F[Ajukan tinjauan]
  F --> G{Administrator menyetujui?}
  G -->|Tidak| H[Tetap nonpublik untuk revisi]
  G -->|Ya| I[Terbitkan media yang diizinkan]
```

## 9. Informasi pelayanan
```mermaid
flowchart TD
  A[Petugas berwenang membuat/mengubah draf layanan] --> B[Isi nama, syarat, langkah, waktu/biaya bila resmi]
  B --> C[Validasi isi dan dokumen]
  C --> D[Ajukan tinjauan]
  D --> E[Administrator memeriksa sumber dan ketepatan]
  E --> F{Disetujui?}
  F -->|Tidak| G[Kembalikan dengan catatan]
  G --> A
  F -->|Ya| H[Terbitkan informasi layanan]
  H --> I[Warga membaca dan mengurus langsung]
```

## Aturan alur
Tidak ada input permohonan, verifikasi surat, pelacakan status, atau penyimpanan data pemohon pada alur pelayanan MVP.



## Refined workflow authority
Status/transisi final ialah Draft, Pending Review, Revision Required, Published, Archived dan ditetapkan di 11-content-workflow-final.md. Konten terbit tetap publik saat revisi baru sedang ditinjau; snapshot revisi dan setiap transisi ditelusuri. Diagram di atas adalah gambaran alur tingkat tinggi, bukan definisi status yang terpisah.


## Finalisasi Prompt 02.6
Gunakan status dan transisi di 11-content-workflow-final.md. Alur standar editor adalah Editor → Administrator → Publikasi; konten operasional Administrator dan konten Super Admin dapat diterbitkan langsung sesuai kewenangan dengan pencatatan. Tidak ada tingkat persetujuan tambahan. Role/hak akses final ada di 05-user-roles-permissions.md.

# Workflow Konten Final

## Status
Draft → Pending Review → Revision Required → Published → Archived. Status Archived dapat dibuka kembali oleh Administrator/Super Admin sebagai revisi Draft.

## Transisi
- Editor membuat atau memperbarui draf milik/yang ditugaskan dan mengirimnya → Pending Review.
- Administrator meninjau konten Editor → Revision Required dengan catatan, atau Published.
- Editor memperbaiki → Pending Review.
- Administrator mengelola konten operasionalnya sendiri sesuai kewenangan dan dapat menerbitkan langsung; tindakan dicatat.
- Super Admin dapat mengelola/menyetujui seluruh konten dan menerbitkan konten sendiri langsung; tindakan dicatat.
- Published dapat diarsipkan oleh Administrator/Super Admin; masa berlaku tidak menyebabkan hard delete.

Tidak ada persetujuan bertingkat. Alur editorial standar: Editor → Administrator → Publikasi. Administrator dan Super Admin dapat menangani konten operasional tanpa review berulang.

## Revisi dan visibilitas
Saat perubahan atas konten Published sedang dikerjakan, versi publik terakhir tetap tampil. Draft/revisi disimpan terpisah sebagai snapshot dan tidak menggantikan versi publik sampai diterbitkan. Setiap transisi, aktor, timestamp, dan catatan relevan dapat ditelusuri melalui content_revisions/activity_logs.

Konten selain Published tidak boleh diakses publik, termasuk melalui URL langsung. Pengumuman/agenda yang melewati valid_until dikeluarkan dari tampilan aktif dan masuk antrean untuk ditinjau/diarsipkan; tidak dihapus otomatis.


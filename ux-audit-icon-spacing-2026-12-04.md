# Audit Jarak Ikon

**Cakupan:** Template Blade aplikasi GrowPOS, terutama tombol, ikon, dan header modal. Bukti visual diambil dari screenshot modal riwayat transaksi POS; cakupan halaman lain ditinjau lewat pola markup.

## Temuan

- **P2 · Keyakinan tinggi — ikon modal POS terlalu rapat.** Tombol tutup memakai `float-right` dan berbagi ruang dengan ikon riwayat di header modal. Screenshot menunjukkan jarak keduanya hampir tidak ada. Sumber: `resources/views/pos/index.blade.php` pada tombol tutup dialog dan header riwayat.
- **Pemeriksaan pola lain — tidak ditemukan kasus serupa yang terkonfirmasi.** CTA berikon umumnya memakai `gap-2` atau `gap-3`; tombol ikon mandiri memakai area klik tersendiri. Tombol tutup pada modal lain dipisahkan dari judul melalui layout flex.

## Perbaikan

Tambahkan jarak horizontal pada tombol tutup modal POS dan pertahankan pola jarak yang konsisten tanpa mengubah ukuran ikon atau layout halaman lain.

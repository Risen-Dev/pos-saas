# Backlog prioritas, roadmap, dan strategi pengujian

Prioritas menggabungkan dampak pada uang/stok, frekuensi tugas, jumlah pengguna, dan ketergantungan implementasi. **P0/P1 di bawah bukan izin untuk mengubah source code sekarang.** Setiap item mengacu pada temuan dan acceptance criteria terperinci di [laporan audit](02-laporan-audit.md).

## 1. Backlog berurutan

| Prioritas | ID | Pekerjaan yang dapat ditinjau | Ukuran | Alasan urutan |
|---|---|---|---|---|
| P0 | F01 | Jadikan riwayat aktivitas halaman manusia, pertahankan API terpisah bila diperlukan | S | Halaman saat ini benar-benar gagal menjalankan tugas |
| P0 | F03 | Normalisasi format angka dan satuan di stocktake | S | Ambiguitas 59 vs 59.000 berisiko membukukan stok salah |
| P0 | F02 | Pratinjau selisih + konfirmasi posting stocktake | M | Guardrail untuk perubahan stok berkonsekuensi tinggi |
| P1 | F05 | Tata ulang filter tanggal laporan pada mobile | S | Angka uang saat ini bisa dibaca dengan periode yang salah |
| P1 | F19 | Perbaiki kontras keterangan finansial yang memakai `ink-400` | S | Caveat yang menentukan arti nominal sekarang di bawah AA |
| P1 | F04 | Review penerimaan PO sebelum posting | M | Stok dan HPP berubah di satu submit; perlu fixture validasi |
| P1 | F06 | Uji dan rapikan tile item POS ≤360 px | M | Jalur jual paling sering; harga/unit sulit dipindai |
| P1 | F07 | Footer total + CTA POS desktop tetap terlihat | M | Mengurangi scroll di setiap transaksi |
| P1 | F15–F16 | Satu pilihan metode pembayaran yang aksesibel dan validasi dini | M | Mengurangi salah metode/submit tak siap |
| P1 | F08 | Task switcher dan status antrean POS mobile yang eksplisit | M | Status penting kini tersembunyi di scroll horizontal |
| P2 | F09–F10 | Susun ulang dashboard dan katalog menurut tugas | M | Memindah informasi utama ke viewport pertama |
| P2 | F11–F12 | Sederhanakan IA dan kosa kata pengaturan/laporan | L | Membantu menemukan fitur, perlu riset dan migrasi label |
| P2 | F13–F14 | Hilangkan container berulang, konsolidasi komponen/token | L | Mengurangi drift setelah arah produk disetujui |
| P2 | F17 | Skala tipografi POS | M | Keterbacaan metadata dan nilai operasional |

## 2. Roadmap implementasi yang diusulkan

### Fase 0 — validasi keputusan (1–2 minggu desain, sebelum kode)

Rekrut owner baru, manager, kasir berpengalaman dari retail dan F&B, termasuk pengguna tablet/telepon. Amati baseline tugas dan perangkat; tree-test IA; uji wireframe satu/dua kolom POS, review stocktake, dan filter laporan. Tulis kontrak status/provider dan kriteria pengecualian. Exit gate: keputusan role layout, istilah navigasi, frekuensi perangkat, dan guardrail stok disetujui oleh product, operasi, finance, serta engineering.

### Fase 1 — koreksi kejelasan berisiko tinggi

Kerjakan F01, F03, F05, F19 lebih dulu; lalu desain dan implementasi F02/F04 setelah review business rule. Route, tenant isolation, lock, idempotency, callback, perhitungan total/HPP, dan format payload tidak berubah tanpa tes ekuivalensi. Exit gate: angka stok dan periode tak ambigu; aktivitas terbaca; preview/konfirmasi sesuai konsekuensi; regresi backend lulus.

### Fase 2 — ruang kerja transaksi

Implementasi POS desktop/mobile F06–F08, F15–F17 dengan rollout bertahap; kesinambungan navigasi workspace F18 sudah diterapkan dan dicatat di [status implementasi](07-status-implementasi.md). Jalur tunai, QRIS otomatis, manual, bon, draft/offline, shift, dan refund diukur terpisah. Gunakan flag untuk perubahan layout tanpa memecah transaksi lintas tenant. Exit gate: waktu tugas dan tingkat koreksi membaik; tidak ada peningkatan duplikasi atau status pembayaran salah.

### Fase 3 — arsitektur dan sistem visual

Migrasi IA F11/F12, dashboard/katalog F09/F10, lalu F13/F14. Mulai dari komponen fondasi, migrasi per domain, hapus style lama hanya setelah perbandingan visual/interaction state. Exit gate: semua route punya navigasi/heading yang dapat diprediksi, token/komponen digunakan konsisten, tidak ada regresi akses per role.

### Fase 4 — kalibrasi dan operasi berkelanjutan

Pantau telemetri waktu tugas, abandoned checkout, retry pembayaran, stock adjustment reversal, dan aksesibilitas. Jalankan uji lapangan pada jaringan yang putus sambung dan hardware yang dipakai toko. Perbarui spesifikasi dari temuan nyata, bukan menambah animasi/card untuk sekadar polish.

## 3. Matriks state dan batas yang wajib dibuktikan

| Area | Default/hover/pressed/focus/selected/disabled | Loading/success/error | Empty/long/overflow/offline | Bukti saat ini dan langkah berikut |
|---|---|---|---|---|
| Login/register | Default + fokus terlihat; form kosong dilihat | Login sukses; error autentikasi belum diuji | Nama panjang, email salah, reset token belum | Jalankan validasi dan pembaca layar pada guest flow |
| Sidebar full/compact/mobile | Full/compact dan active terlihat; drawer mobile ada | Transisi 150–200 ms dari source | Nama tenant panjang, 200% zoom belum | Uji focus order, tooltip compact, nested nav, kembali ke route |
| POS item/cart | Default, item modal, quantity, pay dan disabled kosong terlihat | Add ke cart; submit/pending/paid belum | 320 px, draft kosong; offline/stock conflict belum | Simulasikan semua metode di payment sandbox dan jaringan terkontrol |
| POS modal/sheet | Buka/tutup, Escape, fokus pemicu teruji | Busy dan error submit belum | 320/390 mobile dilihat; konten panjang belum | Tab trap, zoom, reduced motion, keyboard-only, 20 item |
| Katalog/form | Empty validation dan fokus error teruji | Save success/error belum | 320/390, nama panjang belum | Fixture harga 0, duplikat, varian, unit, stok pecahan |
| Tabel operasional | Populated orders/products/shift; empty dapur/promo | Export/load/failure belum | 200+ row, ID panjang, scroll region belum | Uji sort/filter/pagination dan SR header per tabel |
| Stok/PO | Stocktake terbuka dilihat, PO create | Posting belum dijalankan | Konkurensi, perubahan stok, receipt parsial belum | Gunakan database QA terisolasi; periksa nilai sebelum/sesudah dan audit trail |
| Dashboard/laporan | Zero state dan date filter dilihat | Loading/export/error belum | 320/390/768/1440; definisi metrik perlu validasi | Uji date range, data campuran, nilai ekstrem, unduhan |
| Pembayaran/finance/billing | Pilihan metode dan saldo dilihat | Callback/provider, pending→paid/failed belum | Refund/chargeback, expired invoice, offline belum | Sandbox Midtrans, webhook signed, idempotency, rekonsiliasi |
| Dapur/jasa | Empty state dilihat | Status update belum | Antrean banyak, delay, reconnect belum | Task test staf di perangkat sentuh saat jam sibuk |

**State yang belum dieksekusi adalah gap, bukan pass.** Full matrix untuk setiap view/route tetap tercatat di CSV dan inventaris. Untuk view tanpa data/role/token, alasan spesifik ada di `01-inventaris-dan-cakupan.md`.

## 4. Strategi tes sebelum dan sesudah redesign

1. **Baseline tugas nyata:** 5–8 partisipan per role utama; ukur success, durasi, jumlah tap, salah pilih unit/metode, penjelasan status pending, dan rasa yakin. Gunakan skenario retail, F&B, jasa serta dataset besar/kecil. Rekam perangkat, ukuran, dan latensi.
2. **Tes visual dan browser:** Playwright pada 320, 390, 768, 1024, 1440 px; screenshot per halaman dan state; cek hit area, overflow, focus walk, modal trap, zoom 200%, reduced motion, dark OS jika nanti didukung. Bandingkan screenshot berdasarkan tugas, bukan hanya pixel diff.
3. **Aksesibilitas:** axe scan sebagai pembuka, dilanjutkan keyboard dan pembaca layar Indonesia pada checkout, form stok, modal payment, navigasi compact, dan tabel. Semua error terhubung ke field; status pending/paid diumumkan.
4. **Regresi business logic:** suite Laravel untuk tenant isolation, role/plan gates, kuantitas pecahan, harga tier/varian/add-on/discount/pajak, order idempotency, stok, PO HPP, return/refund, bon, shift, dan callback signature. Desain UI baru harus mengirim data ekuivalen.
5. **Tes pembayaran dan offline:** sandbox provider untuk pending, sukses terlambat, gagal, timeout, callback ganda; network interception untuk retry; refresh/tab close; antrean lokal dengan `checkout_key` tetap. Verifikasi tidak ada pembayaran ganda dan pesan tidak mendahului status server.
6. **Tes operasional:** 1–2 hari uji toko dengan hardware yang dipakai (scanner, printer 58/80 mm, tablet/layar sentuh). Catat gangguan, glare, posisi tangan, durasi antrean, dan pembacaan nominal. Keputusan final tidak diambil hanya dari emulasi desktop.

## 5. Kriteria rilis lintas fase

- Tidak ada perubahan hasil perhitungan transaksi, stok, HPP, pajak, diskon, bon, dan ledger pada fixture ekuivalen.
- Akses role, entitlement, tenant scope, dan webhook signature tetap ditegakkan server; route yang berubah label tidak menambah izin.
- Pembayaran pending/offline tidak pernah tampil sebagai lunas; kegagalan dapat dipulihkan tanpa membuat order ganda.
- Alur utama dapat dituntaskan pada perangkat target dengan keyboard dan sentuhan; kontras dan focus WCAG AA teruji pada state nyata.
- Temuan F01–F20 yang masuk fase memiliki screenshot/rekaman sebelum dan sesudah, acceptance criteria, owner keputusan, dan catatan risiko terbuka.

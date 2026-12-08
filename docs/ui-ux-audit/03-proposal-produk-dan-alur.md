# Proposal arsitektur produk, workspace per role, dan alur

Dokumen ini adalah arah untuk divalidasi, bukan instruksi mengubah route, permission, kalkulasi, atau integrasi. Prinsip desain: **satu layar menjawab satu keputusan utama; informasi yang berisiko tetap tampak saat keputusan dibuat; detail sekunder muncul ketika diperlukan**. Bukan dashboard generik dengan card yang saling bersaing.

## 1. Arsitektur informasi yang diusulkan

```
GrowPOS
├─ Jual (workspace kasir)
│  ├─ Transaksi baru / draft
│  ├─ Riwayat & pesanan menunggu
│  ├─ Shift & sinkronisasi
│  └─ Dapur / pengerjaan jasa (jika modul aktif)
├─ Kelola
│  ├─ Produk & menu → kategori, varian/pilihan, harga, label
│  ├─ Persediaan → stok, mutasi, pembelian, pemasok, hitung stok
│  ├─ Pelanggan & piutang
│  └─ Promo
├─ Pantau
│  ├─ Hari ini → penjualan, pengecualian, tugas berikutnya
│  ├─ Laporan → filter dan detail per metrik
│  └─ Keuangan → kas, pembayaran, saldo, pencairan
└─ Atur
   ├─ Profil & jenis usaha
   ├─ Operasional, pajak, loyalitas, struk
   ├─ Staf & akses
   ├─ Paket & tagihan
   ├─ Aktivitas & bantuan
   └─ Profil pribadi
```

**Pola navigasi:** sidebar owner/manager menampilkan 4 tujuan tingkat satu: Jual, Kelola, Pantau, Atur. Dua tingkat berikutnya adalah daftar yang tetap terbuka sesuai lokasi dan pencarian tujuan (“Cari halaman atau tindakan”). Breadcrumb mencerminkan objek, mis. `Kelola / Persediaan / Hitung stok / SO-…`. Tugas yang sering dipakai berada maksimal dua keputusan dari titik masuk. Route URL lama dapat tetap berfungsi. Fitur yang tak diizinkan atau tak termasuk paket tidak diperlakukan sebagai link aktif yang berakhir 403; tampilkan penjelasan paket di tempat yang tepat, dengan keputusan entitlement di server tetap utuh.

**Batas domain yang penting:** “Riwayat transaksi” berisi jual dan status order; “Kas” berisi uang tunai/pengeluaran; “Saldo & pencairan” berisi settlement; “Laporan” menjelaskan metrik dan periode. Satu objek transaksi bisa muncul sebagai rujukan di beberapa domain, tetapi setiap halaman punya tugas jelas.

## 2. Empat mode layout

| Mode | Siapa dan konteks | Struktur | Kapan dipakai | Perilaku penting |
|---|---|---|---|---|
| Sidebar penuh | Owner/manager di desktop | 240–256 px, label dan subgrup; konten menyesuaikan | Pengelolaan dan eksplorasi | Lokasi aktif, tenant, alert dan role selalu jelas; scroll sidebar independen |
| Sidebar compact | Owner/manager yang berpindah cepat | 64–72 px, icon dengan tooltip/accessible name; submenu flyout | Tabel lebar, laporan, pengguna mahir | Ingat pilihan per pengguna/perangkat; tidak mengandalkan `title` browser saja; ekspansi cepat dan tidak menggeser konten saat hover |
| Workspace POS | Kasir/owner sedang jual | Header status + katalog + keranjang/footer pembayaran; task switcher | Transaksi rutin | Status shift/koneksi/antrean tetap terlihat, barang dan total dominan; peran lain tidak menyusup sebagai sidebar admin |
| Focus mode fullscreen opsional | Kasir pada terminal tetap | Workspace POS memenuhi layar, chrome aplikasi minimal | Shift sibuk atau kiosk | Kontrol keluar selalu tampak; keluar tidak membuang keranjang; minta izin browser fullscreen hanya saat pengguna memilih; status jaringan dan shift tidak hilang |

**Layar mobile:** jangan memaksakan versi mini sidebar. POS menampilkan pencarian/barcode, kategori favorit, daftar item dan satu bar keranjang yang mengungkap ringkasan pesanan sebagai layar penuh/sheet; tombol utama pembayaran tetap berada di zona ibu jari. Back office memakai header, pencarian/kontrol utama, lalu data. Tabel kompleks menjadi baris berlabel atau region scroll yang jelas, tergantung tugas. Untuk dapur/jasa, status antrian dan umur order mengalahkan grafis ringkasan.

**Pilihan yang perlu dibuktikan:** 320–360 px satu kolom produk lebih aman untuk produk dengan unit/harga kompleks. Pada tablet ≥768 px split catalog/cart memberi kecepatan. A/B tugas realistis dengan scanner dan sentuhan harus menentukan breakpoint final.

## 3. Alur yang diusulkan

### A. First value owner

`Daftar → verifikasi email → buat usaha → pilih jalur (tambah 1 item / impor / lihat contoh) → cek kesiapan → lakukan transaksi percobaan yang jelas bertanda → buka ringkasan.`

- Item minimum: nama, harga, tipe. Stok, foto, pajak, kemasan, resep, loyalitas dapat dilengkapi sesuai kebutuhan; field yang wajib karena aturan bisnis tetap wajib.
- Contoh data harus jelas apakah data nyata atau preview. Impor menunjukkan jumlah valid/error sebelum menulis; kesalahan baris dapat diunduh/diperbaiki tanpa mengulang file sepenuhnya.
- Kesiapan tidak dinyatakan “siap jual” jika shift, pembayaran, atau katalog belum memenuhi prasyarat. Pengguna dapat kembali ke POS dari tiap langkah.

### B. Penjualan ulang yang cepat

`POS siap → scan/cari/favorit → tambah langsung jika tak ada pilihan wajib → ubah unit/varian/add-on hanya bila relevan → cek keranjang/total → pilih metode → cek jumlah/status → konfirmasi → hasil + struk + transaksi berikutnya.`

| Keadaan | Tampilan dan aksi |
|---|---|
| Keranjang kosong | Fokus pencarian, kategori cepat; CTA pembayaran belum menjadi pusat perhatian. |
| Pilihan item wajib | Dialog/sheet menyebut item dan dampak harga; fokus ke pilihan wajib, tombol tambah menunjukkan total baris. |
| Stok tidak cukup | Cegah sebelum submit, tunjukkan stok tersedia + pilihan koreksi; server tetap menjadi sumber akhir. |
| Tunai | Nominal diterima, kembalian, tombol “Catat pembayaran tunai” setelah data valid; shortcut uang pas. |
| QRIS otomatis | “Buat QR dan tunggu pembayaran”; status menunggu tetap terlihat setelah dialog ditutup; jangan beri struk lunas sampai callback terkonfirmasi. |
| Transfer/QRIS toko manual | Bukti pengecekan dana wajib; label “Catat setelah dana masuk”, bukan “Lunas” tanpa verifikasi. |
| Bon | Pelanggan wajib, jatuh tempo/kewajiban sesuai aturan yang ada; hasil “Piutang tercatat”, bukan “Pembayaran berhasil”. |
| Offline | Hanya jalur yang didukung saat ini; status “tersimpan di perangkat, belum masuk server”, antrean bernomor dan retry dengan `checkout_key` sama. |

### C. Penjualan yang terputus

`Keranjang aktif → buka dapur/jasa/riwayat atau koneksi hilang → simpan draft otomatis dengan waktu/perangkat → kembali → periksa stok/harga terkini → lanjutkan atau buang dengan konfirmasi → pembayaran.`

Jangan diam-diam mengganti harga atau menyatakan transaksi lokal sudah lunas. Jika konflik server, tunjukkan item yang berubah dan apa yang perlu dipilih. Perangkat lokal bukan bukti settlement.

### D. Penerimaan pembelian

`PO dipesan → catat jumlah datang per baris → lihat sisa dan penyimpangan → review efek stok/HPP → konfirmasi penerimaan → nomor mutasi + status parsial/lengkap.`

Penolakan server harus tetap mempertahankan angka yang diketik. Kelebihan dari sisa PO bukan form biasa; butuh jalan koreksi yang eksplisit sesuai aturan pembelian.

### E. Hitung stok

`Mulai sesi → ambil snapshot sistem → isi fisik → review selisih dan nilai → resolve produk belum dihitung/berubah → bukukan → lihat mutasi dan koreksi.`

Satuan, presisi, dan perbandingan harus tampak bersamaan. Server mengulang pemeriksaan stok saat posting. Untuk selisih material, ajukan approval peran yang disepakati organisasi; jangan mengubah gate sepihak dalam desain.

### F. Owner menindaklanjuti pengecualian

`Buka “Hari ini” → lihat 1–3 hal yang perlu tindakan (pembayaran menunggu, stok kritis, selisih shift) → buka record tersaring → periksa bukti → lakukan aksi yang sah → kembali dengan status diperbarui.`

Dashboard baru perlu menjawab: “berapa hasil”, “apa yang perlu saya lakukan”, “apa yang berubah”. Grafik hanya bila membantu keputusan lintas waktu; angka nol dengan periode nol menampilkan penjelasan, bukan deretan card setara.

## 4. Kontrak interaksi lintas fitur

| Jenis aksi | Objek, konsekuensi, dan pemulihan | Pola yang diusulkan |
|---|---|---|
| Navigasi | Mengubah konteks, bukan data | Link dengan tujuan; state aktif dan breadcrumb; simpan draft bila ada input penting |
| Penyesuaian stok / penerimaan PO | Mengubah stok dan/atau HPP | Review delta, konfirmasi bernama, audit trail, koreksi berbasis mutasi baru |
| Pembayaran | Mengubah status uang/order | Satu submit idempoten, state pending/proses/berhasil/gagal, pemulihan dengan order sama |
| Refund/batal | Mengubah uang/stok dan histori | Sebut nominal, item, metode, alasan, batas; review sebelum aksi; hasil dapat ditelusuri |
| Edit katalog/promo | Mengubah item yang bisa dijual | Preview dampak jika aktif di POS, simpan dengan feedback, kembalikan input pada error |
| Penghapusan | Bisa punya efek historis | Jelaskan apakah arsip atau hapus permanen; undo hanya jika benar-benar dapat dibalik |
| Panel/status | Mengubah tampilan, bukan data | Respon seketika, fokus masuk/keluar benar, Escape untuk pilihan yang aman |

## 5. Metrik keberhasilan yang perlu diukur

- P50/P90 waktu dari hasil scan ke item masuk keranjang, dan dari keranjang siap ke status transaksi final, dipisah metode pembayaran. Jangan menggabungkan waktu menunggu QRIS provider dengan waktu interaksi kasir.
- Jumlah tap/klik dan tingkat koreksi per transaksi (hapus item, ubah unit, uang kurang, retry); baseline diukur sebelum perubahan.
- Task success: temukan produk, buat PO, selesaikan opname, jelaskan status pembayaran pending, cari mutasi. Uji owner baru dan operator berpengalaman.
- Kesalahan bernilai uang: salah nominal, order duplikat, selisih stok, pending yang disangka lunas; targetnya turun tanpa mengubah rumus bisnis.
- Aksesibilitas: jalur utama tuntas dengan keyboard, screen reader, zoom 200%, layar 320 px, reduced motion, dan sentuhan.

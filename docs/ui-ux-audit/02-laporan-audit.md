# Laporan audit UI/UX GrowPOS

**Tanggal:** 4 Desember 2026. **Cakupan:** seluruh permukaan web yang terjangkau dengan owner dan kasir QA, lalu pembacaan route, view, komponen, gate, dan business logic untuk area lain. **Audiens:** owner yang belajar sistem dan staf yang melakukan tugas berulang, sering dalam kondisi ramai. **Taruhan:** kesalahan nominal, stok, pembayaran, dan tenant. Temuan hanya diberi keyakinan “teramati di browser” jika benar-benar muncul di sesi ini. Batas cakupan per route ada di [inventaris](01-inventaris-dan-cakupan.md).

## Ringkasan penilaian

GrowPOS telah memiliki fondasi yang baik: POS adalah workspace tersendiri, route kasir diarahkan ke penjualan, sebagian besar halaman tidak menimbulkan scroll horizontal pada 320–390 px, form katalog kosong menampilkan pesan Indonesia dan memfokuskan kolom pertama, modal POS mengembalikan fokus setelah Escape, dan checkout server mengunci serta memvalidasi data tenant. Yang paling perlu dibenahi bukan warna baru; **urutan informasi, keputusan berisiko, dan bahasa angka/status**. Katalog dan laporan di layar kecil menghabiskan viewport pada rangkuman dan kontrol sebelum data utama; pada stocktake, angka tiga desimal tampil seperti ribuan dalam bahasa Indonesia; `/activity-logs` bahkan mengirim JSON sebagai halaman.

Skala: **Blocker** = tugas inti mustahil/kerugian tak dapat dipulihkan; **High** = hambatan besar atau risiko salah keputusan pada jalur penting; **Medium** = biaya rutin/inkonsistensi nyata; **Low** = polish. Tidak ada klaim blocker tanpa mereproduksi kondisi inti. Prioritas backlog juga mempertimbangkan frekuensi, risiko, dan ketergantungan.

## Temuan berdasarkan dampak

### F01 · Halaman aktivitas menampilkan JSON mentah

- **Dimensi/Severity/Confidence/Effort:** Navigasi, feedback · **High** · Teramati di browser · S.
- **Lokasi dan bukti:** `/activity-logs` mengembalikan `Content-Type: application/json`; [screenshot](evidence/screenshots/owner-activity-logs-1440.png). [`ActivityLogController@index`](../../app/Http/Controllers/ActivityLogController.php) mengembalikan paginator langsung. Route terdaftar sebagai GET halaman admin.
- **Masalah dan dampak:** Owner yang menuju riwayat perubahan melihat struktur data tanpa judul, filter, atau aksi. Audit trail menjadi tidak dapat dipakai oleh manusia dan pengguna dapat mengira aplikasi rusak.
- **Rekomendasi:** Render halaman aktivitas dengan waktu lokal, pelaku, objek, tindakan, dan detail aman; sediakan filter dan tautan kontekstual bila diizinkan. Jika endpoint JSON tetap dibutuhkan, pisahkan route API.
- **Acceptance criteria:** GET browser menampilkan H1 dan daftar/empty state; tidak memaparkan JSON mentah; hanya admin tenant terkait melihat entri; filter dan pagination bekerja; endpoint API yang ada tetap kompatibel.

### F02 · Rekonsiliasi stok langsung mengubah angka tanpa layar selisih

- **Dimensi/Severity/Confidence/Effort:** Error prevention, core flow · **High** · Teramati di browser + source · M.
- **Lokasi dan bukti:** `/stocktakes/2` menampilkan tiga input “Hasil fisik” dan satu CTA “Selesaikan & Rekonsiliasi”, tanpa pratinjau perubahan [screenshot](evidence/screenshots/owner-stocktakes-2-1440.png). [`StocktakeController@complete`](../../app/Http/Controllers/StocktakeController.php) memperbarui stok, menulis mutasi, dan menutup sesi dalam satu submit. Backend sudah mencegah stok yang berubah selama hitung.
- **Masalah dan dampak:** Salah ketik 17 menjadi 170 dapat mengubah stok dan langsung memengaruhi jualan berikutnya; pengguna belum melihat daftar selisih dan nilai yang akan dibukukan.
- **Rekomendasi:** Dua tahap: masukkan hasil → ringkasan selisih per item (stok sistem, fisik, delta, satuan, dampak) → konfirmasi bernama “Bukukan penyesuaian stok”. Pertahankan lock, validasi, dan audit trail sekarang; sediakan jalur koreksi setelah posting tanpa menghapus riwayat.
- **Acceptance criteria:** Tidak ada stok yang berubah sebelum konfirmasi kedua; setiap delta dan satuan terlihat; perubahan stok saat sesi berlangsung tetap ditolak; input tetap ada setelah error; hasil posting menampilkan nomor mutasi dan tindakan koreksi.

### F03 · Jumlah stok `59.000` terlihat sebagai 59 ribu

- **Dimensi/Severity/Confidence/Effort:** Data display, content · **High** · Teramati di browser + source · S.
- **Lokasi dan bukti:** `/stocktakes/2` menampilkan `59.000`, `17.000`, dan `170.000` pada “Stok sistem awal” [screenshot](evidence/screenshots/owner-stocktakes-2-1440.png). Template [`stocktakes/show.blade.php`](../../resources/views/stocktakes/show.blade.php) mencetak decimal database mentah dan tanpa unit.
- **Masalah dan dampak:** Pada lokalisasi Indonesia titik berarti pemisah ribuan; `59.000` dapat dibaca lima puluh sembilan ribu, padahal field stok bertipe tiga angka desimal. Ini memengaruhi keputusan rekonsiliasi.
- **Rekomendasi:** Format jumlah sesuai presisi produk (`59 pcs`, `17 kg`, `0,5 kg`) dengan koma desimal dan tanpa nol tidak bermakna; pakai format sama pada fisik, delta, mutasi, PO, dan struk bila berlaku.
- **Acceptance criteria:** Fixture 59, 59.5, dan 59000 tampil sebagai `59`, `59,5`, `59.000` dengan unit yang jelas; screen reader membaca nilai dan unit; nilai tersimpan tetap presisi aslinya.

### F04 · Penerimaan pembelian berpotensi dibukukan tanpa review dampak

- **Dimensi/Severity/Confidence/Effort:** Core flow, error prevention · **High** · Teramati di source; UI detail belum tersedia di fixture · M.
- **Lokasi dan bukti:** [`purchases/show.blade.php`](../../resources/views/purchases/show.blade.php) menyediakan input “Terima sekarang” dan submit “Catat Penerimaan” dalam satu form; [`PurchaseOrderController@receive`](../../app/Http/Controllers/PurchaseOrderController.php) langsung menambah stok dan menghitung ulang HPP rata rata. `/purchases/create` dibuka; route detail PO tidak memiliki data QA.
- **Masalah dan dampak:** Penerimaan parsial, salah unit/jumlah, atau harga beli salah langsung mengubah persediaan dan modal; dampaknya tidak tampak sebelum submit.
- **Rekomendasi:** Ringkasan penerimaan per baris dan efek stok/HPP sebelum posting; bedakan “dipesan”, “diterima”, “sisa”; konfirmasi hanya bila ada jumlah >0. Jangan mengubah rumus HPP atau pemeriksaan tenant.
- **Acceptance criteria:** Tabel review menyebut produk, satuan, jumlah dipesan/sebelumnya/sekarang/sisa, stok dan HPP sebelum/sesudah; submit ganda tidak menggandakan penerimaan; audit trail tetap ada; error mempertahankan input.

### F05 · Tanggal laporan pada mobile hanya selebar 57 px

- **Dimensi/Severity/Confidence/Effort:** Form, responsive · **High** · Teramati di browser · S.
- **Lokasi dan bukti:** `/reports` pada 390 px menaruh form tanggal di sisi judul dalam card header [screenshot](evidence/screenshots/owner-reports-390.png). Kedua `input[type=date]` diukur **57 px** walau value `2026-12-01` dan `2026-12-31`; hanya bagian hari tampak. Source: [`reports/index.blade.php`](../../resources/views/reports/index.blade.php).
- **Masalah dan dampak:** Owner tidak dapat memeriksa rentang tanggal yang sedang memfilter angka uang; laporan bisa dibaca dalam periode yang salah.
- **Rekomendasi:** Pisahkan toolbar filter ke baris penuh di bawah judul pada mobile; label “Mulai” dan “Sampai” terlihat, input cukup lebar untuk tanggal, lalu aksi Terapkan dan ekspor dipisah secara hierarkis.
- **Acceptance criteria:** Pada 320/390 px kedua tanggal lengkap terlihat tanpa tap atau scroll horizontal; periode terpilih tertulis juga di ringkasan; filter keyboard/touch tetap bekerja pada 200% zoom.

### F06 · POS 320 px menekan detail produk hingga harga dan unit pecah

- **Dimensi/Severity/Confidence/Effort:** Core flow, responsive, typography · **High** · Teramati di browser · M.
- **Lokasi dan bukti:** `/pos` 320 px memakai dua kolom; pada Air Mineral QA harga Pak/Dus dan jumlah unit berpecah menjadi beberapa baris kecil [screenshot](evidence/screenshots/owner-pos-320.png). Layar kasir ini dipakai berulang dengan sentuhan.
- **Masalah dan dampak:** Saat antrean ramai kasir perlu menafsir ulang satuan dan harga, meningkatkan risiko salah memilih produk/kemasan.
- **Rekomendasi:** Adaptasi tile berdasarkan lebar dan jenis item: pada ≤360 px gunakan satu kolom kompak atau tile tanpa rincian tier; rincian kemasan muncul di modal item. Pertahankan harga utama, stok relevan, dan nama dalam urutan scan yang stabil.
- **Acceptance criteria:** Di 320 px nama, harga utama, dan satuan terbaca tanpa patah pada angka; minimal 44×44 px target pilih item; item dengan nama panjang, pecahan, tier, dan tanpa foto diuji pada perangkat sentuh.

### F07 · Pembayaran berada di bawah viewport pada POS desktop awal

- **Dimensi/Severity/Confidence/Effort:** Core flow, hierarchy · **Medium** · Teramati di browser · M.
- **Lokasi dan bukti:** Pada `/pos` 1440×900, panel “Pesanan sekarang” menampilkan jenis order, empty state, lookup pelanggan, dropdown pelanggan, tambah pelanggan, catatan, subtotal, total; tombol “Lanjut pembayaran” terpotong di tepi bawah [screenshot](evidence/screenshots/owner-pos-1440.png). Setelah satu item, panel tetap panjang [screenshot](evidence/screenshots/owner-pos-cart-one.png).
- **Masalah dan dampak:** Aksi paling sering pada kasir perlu scroll atau dicari lagi; informasi opsional mendahului total.
- **Rekomendasi:** Panel keranjang punya tiga zona: item yang dapat scroll, detail pelanggan/catatan yang dapat dibuka, dan footer total + CTA yang tetap terlihat. Tetap tampilkan warning stok/bon yang relevan sebelum konfirmasi.
- **Acceptance criteria:** Pada 1366×768 dan 1440×900 total serta CTA terlihat saat keranjang kosong dan berisi 1–20 item; footer tidak menutupi item; keyboard mencapai CTA tanpa scroll yang tidak terduga.

### F08 · Toolbar POS mobile menyembunyikan aksi operasional dalam scroll horizontal

- **Dimensi/Severity/Confidence/Effort:** Navigation, touch · **Medium** · Teramati di browser · M.
- **Lokasi dan bukti:** Pada 320/390 px bar atas menunjukkan “Mulai jualan/Sesi aktif”, “Riwayat”, potongan “Pengerjaan…” dan pesan “Geser menu atas untuk melihat fitur kasir lainnya” [320 px](evidence/screenshots/owner-pos-320.png), [390 px](evidence/screenshots/cashier-pos-390.png).
- **Masalah dan dampak:** Aksi layanan, sinkronisasi, dan bantuan bergantung pada penemuan gestur; status antrean transaksi dapat tersembunyi saat paling dibutuhkan.
- **Rekomendasi:** Pertahankan status koneksi/antrean dalam bar status yang selalu terlihat, pindahkan aksi sekunder ke menu “Lainnya” berlabel dengan badge, dan tampilkan Riwayat sebagai aksi utama. Geser boleh mempercepat, tetapi setiap aksi punya kontrol eksplisit.
- **Acceptance criteria:** Pada 320–390 px kasir menemukan antrean/sinkronisasi tanpa geser; indikator pending tetap terlihat; semua aksi tersedia via keyboard dan touch; tidak ada tindakan penting terpotong.

### F09 · Dashboard menunda angka penjualan di bawah rangkuman sekunder

- **Dimensi/Severity/Confidence/Effort:** Product experience, hierarchy · **Medium** · Teramati di browser · M.
- **Lokasi dan bukti:** Pada `/dashboard` 1440×900, urutan setelah filter adalah “Transfer & QRIS toko diterima”, “Total bon belum lunas”, dan card “Arus Kas Tunai Periode Ini”; “Penjualan lunas” baru muncul dekat tepi bawah [screenshot](evidence/screenshots/owner-dashboard-1440.png). Semua metrik QA pada periode ini nol.
- **Masalah dan dampak:** Owner yang membuka ringkasan untuk mengetahui hasil hari ini harus memindai card sekunder lebih dulu; banyak nol tampak setara pentingnya.
- **Rekomendasi:** Buat ringkasan keputusan: penjualan, transaksi, status pembayaran/selisih yang butuh tindakan, lalu rincian kas dan bon. Saat semua nol, gunakan satu ringkasan tenang dengan penjelasan periode dan CTA sesuai kondisi, bukan deret card kosong.
- **Acceptance criteria:** Penjualan dan tindakan mendesak terlihat di viewport pertama 1366×768; zero state membedakan “belum ada transaksi” dari “tidak ada hasil filter”; setiap angka punya cakupan tanggal dan definisi.

### F10 · Ringkasan produk mobile menunda daftar yang ingin dikelola

- **Dimensi/Severity/Confidence/Effort:** Hierarchy, efficiency · **Medium** · Teramati di browser · S.
- **Lokasi dan bukti:** `/products` 320 px mengurutkan kuota katalog, header, lalu tiga card metrik besar sebelum pencarian; daftar produk berada jauh di bawah viewport [screenshot](evidence/screenshots/owner-products-320.png).
- **Masalah dan dampak:** Manager yang datang untuk mencari atau mengedit item harus scroll melewati statistik yang jarang berubah.
- **Rekomendasi:** Jadikan pencarian dan “Tambah produk” pertama; satukan kuota dan status stok menjadi bar ringkas yang dapat dibuka. Simpan angka yang butuh tindakan dekat hasil filter.
- **Acceptance criteria:** Pada 320/390 px search dan minimal baris produk pertama berada dalam viewport awal, kecuali bila status kritis harus tampil; tidak ada kehilangan informasi kuota atau alert stok.

### F11 · Tiga tujuan “pengaturan usaha” terlalu berdekatan secara konsep

- **Dimensi/Severity/Confidence/Effort:** IA, content · **Medium** · Teramati di browser/source · M.
- **Lokasi dan bukti:** `/settings` berjudul “Sistem Pengaturan Toko” [screenshot](evidence/screenshots/owner-settings-1440.png), `/workspace/settings` “Pengaturan usaha” [screenshot](evidence/screenshots/owner-workspace-settings-1440.png), dan `/business` “Satu usaha, fitur sesuai kebutuhan” [screenshot](evidence/screenshots/owner-business-1440.png). Sidebar tidak menunjukkan perbedaan model ini secara eksplisit.
- **Masalah dan dampak:** Owner perlu menebak apakah jenis usaha, pajak, loyalitas, pegawai, paket, atau profil berada di lokasi yang ia bayangkan. Istilah “workspace” internal tidak membantu keputusan.
- **Rekomendasi:** Satu hub Pengaturan dengan kelompok “Profil usaha”, “Operasional & struk”, “Akses staf”, “Paket & tagihan”, “Riwayat perubahan”, lalu route eksisting bisa dipertahankan di belakang struktur baru.
- **Acceptance criteria:** Uji tree-testing lima tugas pengaturan mencapai ≥80% first choice; setiap halaman memakai judul yang sama dengan entry point; manager melihat read-only atau penjelasan izin yang tepat.

### F12 · Nama navigasi dan judul tujuan tidak konsisten

- **Dimensi/Severity/Confidence/Effort:** IA, copy · **Medium** · Teramati di browser · S.
- **Lokasi dan bukti:** “Verifikasi pembayaran” menuju H1 “Pemeriksaan pembayaran”; “Laporan penjualan” menuju “Laporan Operasional”; “Produk & layanan” menuju “Daftar Produk & Stok”; “Unduhan laporan” menuju “Laci Unduhan Laporan”. Bukti di [runtime-pages.json](evidence/runtime-pages.json) dan [`sidebar.blade.php`](../../resources/views/layouts/sidebar.blade.php).
- **Masalah dan dampak:** Pengguna tidak segera yakin berada di tujuan yang dipilih, dan istilah baru (“Laci”) menambah beban belajar.
- **Rekomendasi:** Tentukan satu label tugas untuk navigasi, H1, breadcrumb, dan bantuan; gunakan “Pembayaran yang perlu diperiksa”, “Laporan”, “Produk”, “Unduhan” bila tes kosa kata mendukungnya.
- **Acceptance criteria:** Seluruh entry nav yang diuji cocok dengan H1 atau breadcrumb yang jelas; tidak ada sinonim untuk objek yang sama tanpa alasan domain; tes pencarian tugas 5/5 lintas role.

### F13 · Banyak card dan container membentuk hierarki semu

- **Dimensi/Severity/Confidence/Effort:** Visual hierarchy, density · **Medium** · Teramati di browser · M.
- **Lokasi dan bukti:** Dashboard memakai header card, filter card, dua KPI card, card arus kas berisi empat mini-card, lalu KPI card lain [screenshot](evidence/screenshots/owner-dashboard-1440.png). Laporan memakai header card dengan form card di dalamnya, lalu card ringkasan dan card kas [screenshot](evidence/screenshots/owner-reports-1440.png).
- **Masalah dan dampak:** Setiap batas berkontras serupa sehingga hubungan dan prioritas informasi sulit dibaca; viewport dipakai untuk padding dan border alih alih keputusan.
- **Rekomendasi:** Satu permukaan utama per tugas, section dipisah ruang/divider, card hanya untuk objek yang benar-benar mandiri atau dapat ditindak. Hilangkan wrapper yang hanya membungkus satu card lagi.
- **Acceptance criteria:** Pada desain baru, setiap batas memiliki fungsi yang didokumentasikan; uji 5 detik menemukan angka utama dan satu next action; jumlah lapisan visual pada area laporan utama tidak lebih dari dua.

### F14 · Bahasa komponen pecah antara POS dan back office

- **Dimensi/Severity/Confidence/Effort:** Design system, maintainability · **Medium** · Teramati di source dan browser · L.
- **Lokasi dan bukti:** [`tailwind.config.js`](../../tailwind.config.js) memiliki palet `primary` dan `pos` paralel. [`pos/index.blade.php`](../../resources/views/pos/index.blade.php) memiliki ≥134 baris berisi nilai hex/padding/font-size/border-radius arbitrer; banyak tombol memakai class panjang berulang. Sementara `<x-page-header>` dipakai 44 kali dan `<x-modal>` sekali; modal lain memakai markup dan animasi berbeda.
- **Masalah dan dampak:** Penyempurnaan ukuran target, state, atau warna harus diulang di banyak tempat; drift makin mungkin saat fitur baru. POS boleh lebih padat, tetapi tidak perlu bahasa dasar yang terpisah total.
- **Rekomendasi:** Satukan token semantik dan kontrak komponen; POS sebagai density mode dengan komponen khusus tugas. Konsolidasi button, field, dialog, status, table, empty state secara bertahap.
- **Acceptance criteria:** Komponen baru memakai token tiga lapis; audit visual pada POS/back office menunjukkan state yang setara; tidak ada raw hex baru di view; komponen lama yang tidak dipakai ditandai/depresiasi setelah migrasi.

### F15 · Pilihan metode bayar tidak memiliki state aksesibilitas yang setara

- **Dimensi/Severity/Confidence/Effort:** Accessibility, interaction · **Medium** · Teramati di source/browser · S.
- **Lokasi dan bukti:** Modal “Pembayaran” [screenshot](evidence/screenshots/owner-pos-payment-dialog.png) memiliki tombol “Tunai”, “QRIS otomatis”, “Catat bon”, “Transfer bank”, “QRIS toko (manual)”. Dalam [`pos/index.blade.php`](../../resources/views/pos/index.blade.php), `:aria-pressed` ada pada bon/transfer/QRIS manual tetapi tidak pada tunai/QRIS otomatis; selection terutama diwarnai hijau.
- **Masalah dan dampak:** Pembaca layar tidak mendapat status pilihan yang konsisten; pengguna keyboard atau dengan persepsi warna berbeda harus menyimpulkan metode aktif dari perubahan form di bawahnya.
- **Rekomendasi:** Pakai satu radio group atau segmented choice yang mengumumkan pilihan terpilih, dengan label metode dan konsekuensi (tunai, menunggu konfirmasi, catat bon).
- **Acceptance criteria:** Kelima metode mengumumkan nama, status terpilih, dan ketersediaan; Tab/arrow mengikuti pola yang dipilih; QRIS disabled offline dijelaskan; state visual tidak bergantung hanya pada warna.

### F16 · CTA pembayaran tunai tampak aktif sebelum nilai uang diterima

- **Dimensi/Severity/Confidence/Effort:** Error prevention, feedback · **Medium** · Teramati di browser/source · S.
- **Lokasi dan bukti:** Modal pembayaran Rp 5.000 menampilkan input “Uang diterima (Rp)” kosong dan CTA hijau “Konfirmasi pembayaran” aktif [screenshot](evidence/screenshots/owner-pos-payment-dialog.png). [`grow-pos.js`](../../resources/js/grow-pos.js) menolak uang kurang setelah submit; input HTML `required` mencegah kosong.
- **Masalah dan dampak:** Kasir dapat mengira transaksi siap diproses, menekan, lalu menerima validasi; pada jalur berulang ini menambah jeda dan ketidakpastian.
- **Rekomendasi:** Saran nominal “Uang pas” atau input fokus otomatis; label CTA mencerminkan metode dan keadaan, serta beri pesan lokal “Masukkan uang diterima” sebelum jaringan. Hindari disabled tanpa penjelasan.
- **Acceptance criteria:** Kasir menyelesaikan jual tunai 1 item dengan keyboard tanpa error yang dapat dicegah; uang kurang/format salah dijelaskan pada field; klik ganda aman; status belum/sudah tercatat jelas.

### F17 · Ukuran teks operasional POS turun ke 9–11 px

- **Dimensi/Severity/Confidence/Effort:** Typography, touch · **Medium** · Teramati di source dan screenshot · M.
- **Lokasi dan bukti:** [`pos/index.blade.php`](../../resources/views/pos/index.blade.php) memakai `text-[9px]`, `text-[10px]`, `text-[11px]` untuk status, chip, dan rincian tertentu; pada 320 px informasi unit dan harga tampak sangat kecil [screenshot](evidence/screenshots/owner-pos-320.png).
- **Masalah dan dampak:** Kasir yang melihat layar dari jarak berbeda atau dalam pencahayaan toko harus mendekat untuk membaca status dan satuan, memperlambat verifikasi.
- **Rekomendasi:** Ukuran 12 px sebagai batas untuk metadata nonkritis, 14 px untuk label operasional, 16 px untuk nilai utama; jangan mengurangi ukuran demi mempertahankan dua kolom.
- **Acceptance criteria:** Nilai/label yang memengaruhi transaksi terbaca pada 320 px dan zoom 200%; tidak terpotong pada string panjang; pemeriksaan kontras di computed style memenuhi AA.

### F18 · Perubahan workspace kasir antara POS dan dapur/jasa kurang menyatu

- **Dimensi/Severity/Confidence/Effort:** Role workspace, orientation · **Medium** · Teramati di browser/source · M.
- **Lokasi dan bukti:** `/pos` memakai shell penuh tanpa sidebar [screenshot](evidence/screenshots/cashier-pos-390.png), sedangkan `/kitchen` memakai app shell dengan sidebar “Jual/Riwayat/Shift/Pengerjaan jasa” [screenshot](evidence/screenshots/cashier-kitchen-1440.png). `cashier-sidebar.blade.php` dan POS toolbar menampilkan tujuan serupa dengan bentuk berbeda.
- **Masalah dan dampak:** Kasir berpindah dari ruang fokus ke layout admin ringan dan kehilangan pola navigasi yang baru dipelajari; konteks transaksi yang sedang berjalan tidak selalu terlihat setelah pindah.
- **Rekomendasi:** Satu task switcher kasir di semua permukaan operasional. POS tetap fokus, dapur/jasa punya workspace sendiri tetapi share status usaha, shift, koneksi, dan jalan kembali ke pesanan. Peringatkan sebelum meninggalkan keranjang berisi item.
- **Acceptance criteria:** Pindah POS↔dapur/jasa mempertahankan state draft sesuai aturan; lokasi saat ini dan jalur balik jelas; tidak ada akses back office baru untuk kasir; uji interruption dan kembali ke transaksi berhasil.

### F19 · Keterangan angka laporan gagal kontras teks normal

- **Dimensi/Severity/Confidence/Effort:** Accessibility, data display · **High** · Teramati di browser + perhitungan kontras token · S.
- **Lokasi dan bukti:** Pada `/reports`, keterangan “Mengikuti tanggal transaksi dan belum dikurangi retur. Periksa bon, pajak, refund, dan biaya sebelum menghitung laba bersih.” dirender **12 px**, computed color `rgb(139, 153, 148)` (`ink-400`). [`reports/index.blade.php`](../../resources/views/reports/index.blade.php) juga memakai `text-ink-400` pada caveat metrik lain. Rasio `#8B9994` terhadap putih adalah **2,97:1**; terhadap `#F7F9F8` **2,80:1**, di bawah 4,5:1 untuk teks normal. [Screenshot laporan](evidence/screenshots/owner-reports-1440.png).
- **Masalah dan dampak:** Keterangan yang menentukan cara menafsir angka penjualan dan laba tampak sangat pucat; pembaca dengan kontras rendah atau layar kasir berkualitas biasa dapat melewatkan syarat perhitungan.
- **Rekomendasi:** Pindahkan keterangan finansial ke token `text.secondary` atau shade baru yang terukur ≥4,5:1 pada permukaan aktual; `ink-400` hanya untuk dekorasi/placeholder yang tetap memenuhi kebutuhan konteks.
- **Acceptance criteria:** Audit computed style pada semua caveat finansial dan state normal/fokus menghasilkan ≥4,5:1; ukuran minimal 12 px hanya untuk metadata nonkritis; definisi metrik masih terlihat pada 320 px dan zoom 200%.

### F20 · Katalog POS tidak menunjukkan jumlah item yang sudah dipilih

- **Dimensi/Severity/Confidence/Effort:** Feedback, efisiensi transaksi · **Medium** · Teramati di browser dan lampiran pengguna · S.
- **Lokasi dan bukti:** `/pos`, grid katalog di kiri dan panel `#order-cart` di kanan. Setelah produk dimasukkan, jumlah tampil di baris keranjang, sedangkan tile katalog yang sama tidak berubah. Kondisi ini terlihat pada screenshot pengguna dan terulang saat memeriksa state POS.
- **Masalah dan dampak:** Saat katalog panjang atau kasir berpindah kategori, item yang sudah masuk sulit dipindai. Kasir berisiko menambahkan item lagi karena status pilihan tersembunyi di panel keranjang.
- **Rekomendasi:** Tampilkan badge ikon keranjang + angka ringkas pada tile produk yang sudah ada di keranjang. Satuan dan pecahan lengkap diumumkan melalui accessible name agar badge tetap hemat tempat; badge harus hilang saat semua baris item dihapus.
- **Acceptance criteria:** Menambah/menaikkan/mengurangi/menghapus item memperbarui badge segera; draft yang dipulihkan menampilkan jumlah yang sama; label aksesibel menyebut kuantitas per satuan bila ada beberapa satuan; kalkulasi total dan payload transaksi tidak berubah.

## Hal yang bekerja dan patut dipertahankan

- POS menyediakan fokus kerja yang jelas, item card dapat diklik, modal memperlihatkan harga berubah, pilihan kemasan, dan nominal sebelum pembayaran; shortcut F6/F8 terbukti membuka draft/riwayat.
- Peran kasir langsung masuk POS; `/orders`, `/shifts`, dan `/dashboard` dialihkan ke panel/ruang kerja yang sesuai. Ini adalah keputusan produk yang masuk akal, bukan kegagalan route.
- Form tambah produk memberi dua field wajib yang jelas, error lokal berbahasa Indonesia, dan fokus kembali ke nama saat submit kosong [screenshot](evidence/screenshots/owner-product-invalid.png).
- Tidak ada scroll horizontal halaman pada rute yang diuji di 320/390 px. Riwayat order dan struk tetap terbaca pada mobile; modal POS dapat ditutup dengan Escape dan fokus kembali ke pemicu.
- Checkout server memeriksa tenant, shift, stok dan idempotency `checkout_key`; callback Midtrans memeriksa signature. Proposal tidak menghapus safeguard ini.

## Keputusan visual lanjutan

Setelah audit awal, pemilik meminta setiap blok informasi bisnis dibungkus surface/card dan ukuran hover navigasi diseragamkan. Preferensi ini menggantikan rekomendasi awal F13 yang terlalu datar pada area ringkasan. Implementasi menggunakan satu surface untuk satu kelompok konten, kartu metrik untuk angka mandiri, dan menghindari wrapper bertingkat yang tidak menambah makna. Status perubahan dan batas verifikasi ada di [catatan remediasi](07-status-implementasi.md).

## Pembanding produk dan keputusan yang diambil

Perbandingan ini meminjam pola tugas, bukan meniru tampilan. [Square POS](https://squareup.com/us/en/the-bottom-line/inside-square/square-pos-redesign?country_redirection=true) menekankan item library, favorit, dan navigasi transaksi yang mudah dijangkau; [Shopify POS](https://help.shopify.com/en/manual/sell-in-person/getting-started/smart-grid) mendokumentasikan smart grid yang dapat disesuaikan; [Lightspeed Retail](https://x-series-support.lightspeedhq.com/hc/en-us/articles/25534118889115-Navigating-in-Retail-POS-X-Series) memisahkan register, inventory, dan reporting dalam struktur kerja yang jelas. [Square](https://squareup.com/us/en/point-of-sale/software/pricing) juga memperlakukan check tersimpan, pembayaran, dan pemulihan sebagai alur yang eksplisit. Inferensinya untuk GrowPOS: percepat pemilihan item dan pembayaran tanpa menyembunyikan status stok/uang; letakkan pengaturan di luar jalur kasir; dan jangan menyebut pembayaran pending sebagai selesai. Fitur yang tidak ada di GrowPOS (misalnya split bill) **bukan** rekomendasi otomatis.

## Pertanyaan produk yang perlu diuji sebelum desain final

1. Perangkat kasir dominan: desktop dengan scanner, tablet sentuh, atau telepon? Ini menentukan satu/dua kolom POS dan prioritas shortcut.
2. Apakah “pelanggan & bon” sering dicari kasir, atau hanya owner? Data tugas dan izin perlu memisahkan lookup saat checkout dari CRM penuh.
3. Kapan stok opname biasa dilakukan dan siapa yang berwenang membukukan selisih besar? Tetapkan ambang review/approval berdasar operasi nyata.
4. Apakah pemasok dan jasa dipakai oleh mayoritas tenant atau modul khusus? IA bisa progresif tanpa mengubah entitlement.
5. Metode pembayaran mana yang paling sering dan apa bukti status provider yang dapat diandalkan? Jangan mendesain status dari asumsi.

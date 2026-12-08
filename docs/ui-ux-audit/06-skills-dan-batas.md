# Penggunaan skills, metode, dan batas audit

## 1. Inventaris skill

Seluruh **39 `SKILL.md`** di `.agents/skills/` dibaca secara programatis untuk inventaris nama, deskripsi, jumlah baris, dan hash; daftar lengkap ada di [`skill-inventory.csv`](skill-inventory.csv). Skill yang sesuai tugas dipakai secara terkoordinasi menurut spesialisasi, bukan dijadikan batas kreativitas. Audit awal selesai sebagai discovery dan proposal; setelah itu pengguna meminta seluruh temuan diperbaiki, lalu menetapkan preferensi tambahan agar blok konten bisnis memakai surface/card yang konsisten.

| Fokus | Skill relevan yang dipakai | Pengaruh konkret |
|---|---|---|
| Proses/evidence | `using-superpowers`, `ux-audit`, `brainstorming` | Gate scope, perbedaan bukti browser/source/hipotesis, severity berbasis dampak, proposal tanpa menulis kode produk |
| Produk/flow | `product-design`, `product-design-and-ux`, `interface-design`, `impeccable` | Peta tugas per role, konsekuensi aksi stok/uang, state dan recovery, IA empat domain serta empat mode workspace |
| Browser/QA | `ui-verification`, `webapp-testing`, `e2e-playwright-testing` | Playwright login QA, route sweep, screenshot 320–1440 px, state POS, ukuran tanggal, compact sidebar, fokus dan shortcut |
| Visual/system | `design-system`, `typography-audit`, `frontend-design`, `brand`, `ui-ux-pro-max` | Token tiga lapis, density mode, skala angka/teks, nada brand, pemeriksaan landing dan data pencarian lokal |
| Aksesibilitas | `fixing-accessibility`, `web-design-guidelines` | Nama kontrol, radio/metode bayar, fokus dialog, label error, target sentuh, reduced motion, pemisahan state teramati dan belum teruji |
| Motion/polish | `apple-design`, `emil-design-eng` | Animasi berfungsi menjelaskan perubahan, kontinuitas sheet/dialog, durasi singkat, reduced motion, respons cepat pada transaksi berulang |
| Verifikasi akhir | `verification-before-completion` | Pemeriksaan artefak, link, jumlah route/view/screenshot, dan git diff sebelum menyatakan audit selesai |

`ui-ux-pro-max` dijalankan pada kueri “retail point of sale operational SaaS minimal interface” dan “error summary validation”. Kueri pertama mengembalikan palet gelap merah yang tidak sesuai konteks GrowPOS; rekomendasi palet itu **ditolak**. Pedoman validasi form dari kueri kedua cocok dengan perilaku yang diamati. Ini contoh alasan skill dipakai sebagai sumber ide, bukan otoritas desain. Pembanding eksternal memakai dokumentasi resmi Square, Shopify POS, dan Lightspeed pada laporan.

Skill lain dalam CSV tidak dipakai untuk memaksakan proses yang salah: `banner-design`, `slides`, `design-md` memerlukan jenis artefak berbeda; `laravel-testing` dan `test-driven-development` untuk menulis tes/fitur, sedangkan audit ini tidak mengubah produk; `using-git-worktrees`, `executing-plans`, `finishing-a-development-branch` untuk implementasi; `dispatching-parallel-agents` dan `subagent-driven-development` tidak diperlukan; `writing-skills`, `diagnosing-superpowers`, dan skill install/review kode lain bukan permintaan ini. `tailwind-best-practices` dan `ui-styling` berguna saat implementasi, tetapi spesifikasi saat ini tetap framework-neutral. Seluruh keputusan final dibatasi oleh bukti produk dan ketentuan keamanan/tenant yang ada.

## 2. Metode audit yang benar-benar dijalankan

1. Membaca tree repository dan daftar route Laravel; memetakan 118 view, komponen, layout, JS, middleware, gate, controller utama, dan service transaksi/stok. Perubahan workspace yang sudah ada tidak disentuh.
2. Menjalankan server Laravel lokal pada port 8088; login owner dan kasir QA. Playwright Chromium memuat 95 kombinasi route/viewport pada probe utama/sekunder dan menyimpan 104 screenshot termasuk interaksi.
3. Meninjau screenshot individual dan contact sheet, lalu menguji POS item→keranjang→modal pembayaran **sebelum submit**, validasi katalog kosong, modal riwayat, F6/F8, Escape, compact sidebar 260→73 px, date input laporan 57 px, dan respons JSON activity log.
4. Menghubungkan temuan dengan route/view/controller; menandai state yang belum dapat dijalankan sebagai gap. Source bukan pengganti browser untuk timing, fokus, dan visual.
5. Membandingkan pola tugas dari sumber resmi POS modern; mengambil hanya pola yang sesuai pekerjaan GrowPOS dan mempertahankan semua gate bisnis.

## 3. Batas dan kejujuran cakupan

- Tidak ada akun QA manager, admin platform, tenant Scale, atau invoice berisi data. Gate dapat dibaca pada source, tetapi pengalaman visual role/plan itu belum diverifikasi.
- 30 route GET yang tidak dibuka beserta alasan per route tercatat di [inventaris](01-inventaris-dan-cakupan.md); mayoritas endpoint data, export, token, status akun, atau objek yang tidak tersedia. Tidak semua 154 route adalah halaman visual.
- Browser capture shell aplikasi mengambil viewport pertama karena area konten scroll internal. Halaman bawah, overlay lain, ekstrem data, dan 200% zoom tidak diklaim terinspeksi lengkap. Screenshot 104 adalah bukti kondisi yang disebut, bukan bukti semua state.
- Tidak ada pembayaran nyata, refund, penutupan shift, rekonsiliasi stok, penerimaan PO, penghapusan, atau perubahan tenant yang disubmit. Flow tersebut dinilai dari entry point dan source; risiko perlu diverifikasi pada QA terisolasi sebelum implementasi.
- Kontras WCAG, pembaca layar, perangkat fisik touchscreen/scanner/printer, jaringan buruk, performa lapangan, dan RUM belum diukur. Rencana uji ada di roadmap.
- Tinjauan pasca-perbaikan dilakukan pada viewport desktop dan 320/390 px melalui browser; perangkat kasir fisik dan seluruh kombinasi data ekstrem tetap memerlukan validasi lapangan.
- `/reports/ai-analysis` 403 untuk tenant Growth adalah gate paket yang diharapkan, bukan temuan UX tanpa bukti lain. Redirect kasir dari `/orders`/`/dashboard` ke POS juga disengaja.

## 4. Batas implementasi remediasi

Tidak ada perubahan pada role, permission, tenant isolation, data, perhitungan transaksi, stok, HPP, atau Midtrans. Remediasi menyentuh penyajian UI, filter baca, label, dan affordance konfirmasi pada view; perubahan scope dan pemeriksaan per temuan dicatat di [`07-status-implementasi.md`](07-status-implementasi.md). Alur yang memerlukan fixture PO atau transaksi berisiko tidak disubmit selama tinjauan visual.

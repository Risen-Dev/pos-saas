# Spesifikasi arah visual, design system, dan motion

**Arah: Modern Retail Workspace.** Permukaan kerja terang dan tenang; teks serta angka memimpin; hijau menandai aksi utama dan hasil positif, bukan semua elemen; warna bahaya hanya saat konsekuensinya nyata. Kesan premium berasal dari proporsi, ketepatan angka, ritme ruang, dan konsistensi interaksi. POS lebih padat daripada back office, tetapi berbagi bahasa visual yang sama. Proposal token ini perlu diuji dalam prototipe dan kontras computed style sebelum implementasi.

## 1. Prinsip komposisi

1. Setiap halaman punya satu fokus: daftar yang bisa ditindak, ringkasan keputusan, form, atau proses. H1 dan satu aksi primer berada dekat objek tersebut.
2. Setiap blok informasi mandiri ditempatkan di surface/card yang jelas. Relasi di dalam satu blok memakai ruang dan divider; hindari konten bisnis yang tampak mengambang tanpa batas. Hindari card bertingkat untuk satu objek dan jaga ukuran, radius, border, serta hover tetap konsisten.
3. Beri ruang tidak merata sesuai kebutuhan: header rapat ke filter, section utama lega, metadata rapat ke nilainya. Grid 4 px adalah alat, bukan alasan memberi padding besar di semua tempat.
4. Tampilkan status uang/stok bersama satuan, periode, asal data, dan tindakan terkait. Warna selalu didampingi kata atau ikon.
5. Density mode: `comfortable` untuk setup/laporan, `operational` untuk tabel, `register` untuk POS. Ukuran teks penting dan target sentuh tidak boleh menyusut hanya karena density bertambah.

## 2. Arsitektur token tiga lapis

**Primitive → semantic → component.** Nilai berikut adalah titik awal desain yang terikat pada identitas hijau sekarang; tim dapat menyesuaikan setelah uji visual/kontras. Komponen tidak mengambil hex langsung.

| Primitive | Nilai awal | Semantic | Pemakaian |
|---|---:|---|---|
| `green.900` | `#0B3D2E` | `ink.accent` | Judul/teks penekanan tertentu |
| `green.700` | `#12664B` | `action.primary` | CTA utama, aktif |
| `green.100` | `#DCF3E9` | `surface.selected` | Item terpilih |
| `neutral.950` | `#1A2421` | `text.primary` | Isi utama dan angka |
| `neutral.700` | `#465550` | `text.secondary` | Penjelasan penting |
| `neutral.100` | `#F7F9F8` | `surface.canvas` | Kanvas aplikasi |
| `white` | `#FFFFFF` | `surface.raised` | Dialog, panel fokus |
| `neutral.200` | `#E3E9E6` | `border.subtle` | Divider, field |
| `amber.700` | `#B45309` | `status.warning.text` | Menunggu/perlu perhatian |
| `red.700` | perlu validasi | `status.danger.text` | Gagal/destruktif |

| Semantic | Component token | Perilaku |
|---|---|---|
| `action.primary` | `button.primary.bg`, `.hover`, `.pressed` | Satu primary per konteks tugas; label menyebut aksi dan objek bila berisiko |
| `surface.raised` | `dialog.bg`, `sheet.bg`, `panel.bg` | Modal dan sheet memakai kedalaman seperlunya |
| `border.subtle` | `field.border`, `table.divider` | State error/focus mengubah border dan ring, bukan hanya warna teks |
| `text.primary/secondary` | `metric.value`, `metric.caption`, `field.label` | Nominal dan satuan memiliki prioritas jelas |
| `status.*` | `badge.*`, `notice.*`, `timeline.*` | Sama di POS, laporan, order, finance |

Satu mode register boleh punya alias (`register.surface`, `register.action`) tetapi harus mewarisi semantic di atas. Ini mengganti hubungan palet `primary` dan `pos` yang sekarang paralel. Tema gelap tidak menjadi prioritas sebelum mode terang, kontras, dan ketepatan status selesai; token semantic membuatnya mungkin kelak.

## 3. Tipografi, ukuran, dan angka

| Role | Spesifikasi awal | Aturan |
|---|---|---|
| Display terbatas | Plus Jakarta Sans 28–32/1.15, 600–700 | Hanya landing/onboarding atau hero yang menjelaskan langkah penting |
| Judul halaman | Plus Jakarta Sans 24–28/1.25, 700 | Satu H1; mobile bisa 22–24 tanpa menekan toolbar |
| Judul section | Inter/Plus Jakarta Sans 16–18/1.35, 600 | Menyatakan objek/tugas, bukan “Informasi” generik |
| Body/control | Inter 16/1.4–1.55 untuk body; 14–16 untuk kontrol, 400–600 | Label kasir dan nilai penting minimal 14; input 16 pada mobile agar tidak memicu zoom otomatis |
| Metadata | Inter 12–13/1.4, 500 | Tidak untuk nominal, satuan, warning, atau aksi; 9–11 px dieliminasi dari informasi operasi |
| Angka tabular | Inter/IBM Plex Mono dengan `tabular-nums` | Nominal sejajar kanan di tabel, jumlah pakai format Indonesia dan unit; mono hanya bila membantu scan |

**Format data:** `Rp 5.000` untuk uang; `59 pcs`, `0,5 kg`, `1.250,75 kg` untuk kuantitas sesuai presisi; persen menyebut basis, mis. “Margin kotor 24% dari penjualan sebelum pajak”. Waktu menampilkan zona atau konteks `WIB` bila keputusan antar shift penting. Nol berarti nol; `—` berarti tidak tersedia; “menunggu” berarti belum final. Jangan mengubah definisi/rumus laporan di lapisan UI.

## 4. Ukuran, lapisan, dan density

- Spacing primitive: 4, 8, 12, 16, 24, 32, 48 px. Gunakan 20 dan 40 hanya saat hubungan objek menuntutnya; hindari padding arbitrer per halaman.
- Kontrol utama touch: tinggi target minimum 44 px; POS ideal 48–56 px. Desktop tabel padat boleh lebih kecil jika target efektif tetap memadai dan teruji. Jarak antartarget mencegah salah sentuh.
- Radius: field/segmen 8 px, panel 12 px, dialog 16 px, pill hanya badge/avatar. Shadow halus hanya permukaan yang benar-benar mengambang; section biasa memakai divider.
- Sidebar: penuh ±248 px, compact ±72 px; konten tidak melebar melebihi measure yang nyaman. Panel POS desktop dua kolom dengan order rail ±360–420 px, footer total tetap. Mobile 320–390 px satu alur dan sheet order.
- Elevation tokens: `base`, `raised`, `overlay`, `toast`; overlay tidak boleh menjadi wadah overlay lain tanpa kontrak fokus.

## 5. Spesifikasi komponen

| Komponen | Anatomy dan varian | State yang wajib |
|---|---|
| Button/action link | Label verba; icon opsional; primary/secondary/quiet/danger; ukuran desktop/register | default, hover, pressed, focus-visible, disabled + alasan, busy dengan label stabil, success/error hasil |
| Icon button | Accessible name, tooltip jika konteks kurang, minimum target | semua state di atas; tidak hanya icon atau `title` pada sidebar compact |
| Text/number/date field | Label menetap, hint, prefix/suffix unit, error terhubung | empty, filled, focus, invalid, disabled, readonly, saving, server error; input tidak hilang setelah gagal |
| Select/choice | Label, selected, jumlah opsi masuk akal; radio untuk metode bayar eksklusif | keyboard arrows atau native behavior, selected diumumkan, offline disabled dengan sebab |
| Table/list | Header, unit, numeric alignment, filter state, row action | loading, populated, no data, no result, error, long name, many rows; mobile card hanya bila relasi kolom tetap jelas |
| Badge/status | Kata status + icon/warna; mapping lintas domain | paid, pending, unpaid, failed, cancelled, queued, synced; jangan memakai “sukses” untuk pending |
| Dialog/sheet | Judul spesifik, isi, konsekuensi, aksi primer dan tutup | fokus awal, trap, Escape jika aman, restore focus, scroll body, mobile safe area, busy tidak dapat didobel |
| Toast/notice | Pesan singkat hasil dan next action; error penting persisten | announce polite/assertive sesuai urgensi, close, hover/focus pause, tautan pemulihan |
| KPI/summary | Nilai, satuan, definisi/period, perubahan dan tindakan bila ada | loading, zero, unavailable, stale; bukan card dekoratif |
| POS item tile/cart line | Nama, harga per unit, stok relevan; badge ringkas ikon keranjang + angka saja dengan detail satuan pada accessible name; line berisi pilihan/qty/harga | selected/added/stock changed/disabled; jumlah selalu sinkron dengan cart; feedback <100ms, tanpa animasi yang menghambat |
| Empty state | Apa yang kosong dan mengapa; satu next action | bedakan belum ada data, filter tanpa hasil, data tidak dapat dimuat |

### Perubahan interaksi dan alasan

| Sebelum (teramati) | Sesudah (proposal) | Mengapa |
|---|---|---|
| Sidebar compact menyisakan icon dengan `title` browser | Tooltip instan dan nama aksesibel yang konsisten | Pengguna sentuh/keyboard tidak bergantung pada hover lama |
| Modal POS untuk tunai/QRIS/bon memakai state pilihan berbeda | Satu grup pilihan eksklusif dengan status diumumkan | Menurunkan salah metode dan menyamakan keyboard/screen reader |
| Card laporan di dalam card header | Header sederhana, toolbar filter penuh, section dipisah ruang | Mengembalikan lebar dan hirarki pada mobile |
| Stocktake langsung “Selesaikan & Rekonsiliasi” | Review selisih lalu “Bukukan penyesuaian stok” | Konsekuensi dan nilai terlihat sebelum commit |
| Peralihan POS ↔ dapur menukar shell | Task switcher tetap dengan status shift/koneksi yang sama | Orientasi kasir tetap utuh saat berpindah tugas |

## 6. Motion system

Motion menjelaskan perubahan tempat atau status; transaksi sering harus terasa cepat tanpa koreografi. **Hindari animasi pada setiap penambahan item, shortcut keyboard, angka total, atau pembayaran**. Gunakan motion untuk dialog/sheet, navigasi konteks, toast, dan status yang membutuhkan kontinuitas.

| Transisi | Durasi awal | Easing dan perilaku |
|---|---:|---|
| Hover/focus warna | 80–120 ms | `ease-out`; fokus tampak langsung, tidak menunggu animasi |
| Press feedback | 60–100 ms | perubahan warna/elevation; tidak menggeser target |
| Tooltip | delay 150–250 ms pointer, 0 ms keyboard | muncul dekat pemicu; tutup tanpa delay panjang |
| Disclosure/sidebar | 140–180 ms | `cubic-bezier(.2,.7,.2,1)`; tinggi/opacity halus, konten tidak lompat |
| Dialog desktop | buka 180–220 ms, tutup 140–180 ms | fade overlay + translate 6 px/scale .98→1; dapat diinterupsi |
| Sheet mobile | 200–260 ms | masuk/keluar sepanjang sumbu yang sama; gesture drag hanya jika ada tombol tutup/setara |
| Toast | 160–220 ms | masuk dari tepi yang sama dengan keluar; status tidak hilang sebelum terbaca |
| Perpindahan halaman | 100–180 ms jika membantu orientasi | pertahankan struktur; jangan menahan navigasi atau membuat shimmer untuk respon cepat |

`prefers-reduced-motion: reduce` menghapus transform dan gerak dekoratif, tetapi perubahan state tetap jelas dengan teks/fokus. Loading >300 ms memberi feedback di tempat; >1 s boleh skeleton yang mengikuti bentuk konten; pembayaran/provider menampilkan status persisten serta jalan keluar yang aman. Semua angka durasi adalah hipotesis awal untuk uji perangkat kasir rendah daya, bukan target estetika tanpa pengukuran.

## 7. Kriteria aksesibilitas dan kualitas visual

- Target WCAG 2.2 AA: kontras teks biasa ≥4,5:1, teks besar/komponen grafis relevan ≥3:1; ukur pasangan pada state nyata, termasuk disabled/error/selected. Jangan menyatakan pass hanya dari nama token.
- Alur kasir, onboarding, stocktake, dan pembayaran dapat diselesaikan tanpa mouse. Fokus terlihat dan kembali ke pemicu setelah dialog; tidak ada trap selain dialog aktif.
- Pada 320 px dan zoom 200%, tugas inti tetap selesai; scroll horizontal hanya pada region data berlabel, bukan seluruh halaman. Layar sentuh diuji dengan jari, bukan hanya emulasi pointer.
- Status transaksi dan nominal tidak dikomunikasikan lewat warna saja; loading, offline, pending, gagal, retry dan sukses memiliki teks yang tidak ambigu.
- Waktu respons lokal (tap/keypress ke feedback) diupayakan <100 ms pada perangkat sasaran; metrik performa harus dibaca per perangkat dan koneksi nyata, bukan hasil satu laptop QA.

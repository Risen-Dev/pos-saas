# Inventaris halaman, komponen, alur, dan cakupan

## 1. Kondisi audit

Platform: aplikasi web Blade, Tailwind 3, Alpine, Turbo; bahasa Indonesia; pengguna campuran antara staf operasional berpengalaman dan pemilik usaha baru. Transaksi, piutang, stok, dan pembayaran bernilai uang sehingga keterbacaan nominal, status, dan pemulihan lebih penting dari dekorasi. Sesi Playwright Chromium memakai data QA lokal, `id-ID`, zona waktu Asia/Jakarta, viewport 1440×900, 768×900, 390×844, dan 320×844. Tidak ada pembayaran sungguhan atau submit transaksi selama audit.

Sumber utama: `routes/web.php`, `routes/auth.php`, `AppServiceProvider`, middleware role/tenant/subscription, controller, service transaksi, Blade, CSS/JS, serta screenshot browser. Route list menghasilkan **154 route** (81 GET). **51 dari 81 GET** dibuka langsung dalam browser, termasuk route parameter yang memiliki data QA; 30 sisanya berisi endpoint data/unduhan, autentikasi bersyarat, token/objek yang tidak tersedia, atau konsol platform. Ada **118 view**; semuanya tercatat pada `view-inventory.csv`, termasuk email dan template pagination vendor. Ada **95 pemuatan** dalam probe utama dan sekunder plus pemeriksaan interaksi; **104 screenshot**. Angka ini menunjukkan cakupan, bukan klaim bahwa semua state telah diuji.

### Matriks role dan gate yang ditemukan

| Peran/kondisi | Masuk/ruang kerja | Otoritas utama | Bukti |
|---|---|---|---|
| Owner/admin bisnis | Ringkasan; sidebar 260 px atau 72 px; POS terpisah | Katalog, stok, pembelian, pelanggan, kas, laporan, pegawai, pengaturan, finance; beberapa fitur dibatasi paket | Browser owner; `routes/web.php`, `AppServiceProvider.php` |
| Manager | Back office dengan route `manager`; keuangan dan pegawai terbatas | Katalog, stok, pembelian, laporan, menu | Source middleware/gate; akun QA manager tidak tersedia |
| Kasir | Langsung ke `/pos`; riwayat/shift berupa panel POS; dapur/jasa dapat dibuka lewat shell | Jual, order miliknya, shift, CRM sesuai paket; back office ditolak/dialihkan | Browser kasir; `OrderController`, `ShiftController`, `DashboardController` |
| Admin platform | Konsol penarikan | Persetujuan penarikan di gate `platform-admin` | Source; akun admin platform tidak tersedia |
| Belum verifikasi/tenant/subscription | Verify, setup bisnis, billing | Akses operasional digate | Source middleware; sebagian first-run QA ditelusuri via route, tidak disubmit |
| Paket Growth QA | QRIS/CRM tersedia, AI Scale tidak | `/reports/ai-analysis` mengembalikan 403 | Browser owner; gate fitur |

Tenant isolation bukan mekanisme visual: model memakai scope tenant, controller transaksi memeriksa `tenant_id`, dan webhook memverifikasi signature. Usulan desain tidak boleh mengubah pemeriksaan ini.

## 2. Inventaris halaman yang dibuka

Kode: **V** = screenshot/DOM browser; **S** = source; **G** = gate/redirect memang disengaja. Bukti tiap route ada di `evidence/runtime-pages.json` atau `runtime-secondary.json`. Kolom catatan adalah keputusan audit singkat, bukan daftar temuan lengkap.

| Domain | Halaman/route | Cakupan | Catatan |
|---|---|---|---|
| Publik | `/`, `/login`, `/register`, `/forgot-password` | V desktop/mobile | Landing dan form auth tampil; reset token, Google OAuth, dan verifikasi email perlu fixture khusus. |
| Onboarding | `/getting-started`, `/tenants`, `/tenants/create`, `/tenants/1/edit`, `/business` | V; source first-run | Jalur katalog pertama tersedia; submit import dan bisnis baru tidak dijalankan. |
| Ringkasan | `/dashboard` | V 1440/768/390/320 | Hierarki informasi dan zero state dinilai. Kasir diarahkan ke POS. |
| Transaksi | `/pos`, modal item/cart/pembayaran/riwayat; `/orders`, `/orders/9`, `/orders/9/print` | V owner/kasir/mobile | Checkout berhenti sebelum konfirmasi pembayaran; refund dan QRIS aktual belum dieksekusi. |
| Pelanggan | `/customers`, `/customers/1` | V | Daftar, profil, piutang, loyalitas terlihat; kartu publik bertoken belum diuji. |
| Promo | `/discounts`, `/discounts/create` | V; S edit | Form dan empty state dilihat; tidak ada diskon QA untuk membuka edit. |
| Shift/pembayaran | `/shifts`, panel shift POS, `/payments/review` | V; S endpoint aksi | Shift owner aktif; kasir memakai panel POS. Penutupan, review, dan rekonsiliasi tidak disubmit. |
| Katalog | `/products`, `/products/create`, `/products/3/edit`, `/products/3/label`, `/categories`, `/menu/configure` | V desktop/mobile | Validasi produk kosong diuji; delete, import, varian, resep tidak disimpan. |
| Persediaan | `/inventory`, `/inventory/history`, `/stock-movements`, `/materials`, `/suppliers`, `/purchases`, `/purchases/create`, `/stocktakes`, `/stocktakes/2` | V; S penerimaan PO | Detail pembelian tidak ada dalam dataset; selisih opname ditelusuri sampai sebelum submit. |
| Produksi/jasa | `/kitchen`, `/services` | V owner/kasir | Data antrean kosong; status berubah dan eskalasi belum dijalankan. |
| Uang | `/cash`, `/finance` | V | Saldo dan ledger terlihat; penarikan tidak disubmit. |
| Analitik | `/reports`, `/reports/exports`, `/reports/ai-analysis` | V; G AI 403 | Rentang tanggal dan tampilan laporan dinilai; AI dan unduhan file memerlukan paket/data. |
| Pengaturan | `/settings`, `/workspace/settings`, `/employees`, `/profile`, `/profile/edit`, `/billing`, `/help` | V | Struktur akun/usaha dan form dinilai; invoice tertentu tidak ada. |
| Aktivitas | `/activity-logs` | V | Mengembalikan `application/json`, temuan F01. |

### Route GET yang tidak dibuka dan alasan

- Endpoint data/health/storage: `api/check-email-verification`, `api/pos/recommendation`, `materials/{id}/history`, `orders/{id}/check-status`, `pos/check-payment-status/{order}`, `pos/customers/lookup`, `reports/exports/status-json`, `shifts/current`, `shifts/summary`, `sanctum/csrf-cookie`, `storage/{path}`, `up`. Dinilai lewat source dan kontrak flow, bukan sebagai halaman visual.
- Unduhan/ekspor: `menu/export`, `menu/template`, `reports/export-excel`, `reports/exports/download/{id}`. Tidak dibuka karena menghasilkan file atau membutuhkan artefak; antarmuka pemicunya sudah terlihat.
- Autentikasi/token: `auth/google`, `auth/google/callback`, `reset-password/{token}`, `confirm-password`, `verify-email`, `verify-email/{id}/{hash}`, `loyalty/card/{token}`. Memerlukan akun/status/token khusus; form login/register/forgot sudah dibuka.
- Data atau akses yang tidak ada pada fixture: `billing/invoices/{invoice}`, `billing/invoices/{invoice}/check-status`, `discounts/{discount}/edit`, `purchases/{purchase}`, `service-orders`, `service-orders/{service_order}`, `withdrawals` (platform admin). `/setup-business` memiliki view yang sama dengan alur tambah bisnis tetapi hanya muncul bagi admin tanpa tenant; fixture itu belum dipakai untuk submit.

## 3. Inventaris komponen dan pola UI

Semua 118 view ada di CSV. Komponen bersama `resources/views/components/`: `application-logo`, `auth/field`, `auth/shell`, `auth-session-status`, `business-overview`, `button`, `card`, `danger-button`, `dropdown`, `dropdown-link`, `icon`, `input-error`, `input-label`, `modal`, `nav-link`, `page-header`, `password-toggle`, `primary-button`, `responsive-nav-link`, `secondary-button`, `sidebar-link`, `skeleton`, `text-input`, `toast-stack`, dan komponen landing (`cta-section`, `feature-card`, `footer`, `hero`, `nav-link`, `navbar`, `pricing-card`). Layout: `app`, `cashier-sidebar`, `guest`, `navbar`, `navigation`, `sidebar`, `user-menu`. Modul perilaku: `grow-pos`, `pos-state`, `navigation`, `dialogs`, `motion`, `notifications`, `connection-status`, `currency-input`, `loyalty-card`.

| Keluarga | Implementasi yang terlihat | State yang diuji | Celah pemeriksaan |
|---|---|---|---|
| Navigasi | Sidebar owner penuh/compact; drawer mobile; shell kasir dan POS; Turbo links | Active, collapse, route, shortcut F6/F8 | Traversal screen reader dan 200% zoom belum lengkap |
| Tombol/tautan/icon | Shared `page-header`, tombol spesifik halaman, icon Font Awesome | Default, disabled, fokus pada modal dan form | Hover/pressed dan hit area seluruh 118 view belum diukur |
| Form | Auth, katalog, laporan, stocktake, pembelian, pengaturan | Validasi kosong katalog, fokus kolom salah, date width | Server failure, format panjang, input ekstrem perlu fixture |
| Tabel | Orders, products, inventory, shift, cash, stocktake, customers | Screenshot desktop/mobile utama | Ratusan baris dan screen reader tabel belum diuji |
| Dialog/drawer | POS item/pay/history, delete, add employee, configure menu | POS buka/tutup, Escape, fokus, mobile | Seluruh dialog destruktif dan nested state belum dijalankan |
| Feedback | Toast, alert, status, skeleton, queue/offline | Status dasar dalam UI, code path queue | Offline/latency/payment failure memerlukan simulasi terisolasi |
| Kartu/section | Dashboard/report, POS tile, onboarding, billing | Screenshot dan visual scan | Tema gelap tidak tersedia; tidak dinilai sebagai gagal |

`<x-icon>` dipakai luas (279 pemanggilan terdeteksi), `<x-page-header>` 44, sedangkan `<x-modal>` hanya satu pemanggilan dan banyak halaman memakai dialog sendiri. `components/button.blade.php` dan `components/card.blade.php` tercatat tetapi tidak ditemukan pemanggilannya dalam view. Ini dasar rekomendasi konsolidasi, bukan bukti bahwa komponen yang tidak terpakai merusak UI.

## 4. Inventaris alur dan state

| Alur | Pelaku | Start → hasil | Bukti | State yang belum dieksekusi |
|---|---|---|---|---|
| Daftar → verifikasi → buat bisnis | Owner baru | Guest → setup → katalog pertama | V guest/setup, S middleware | email nyata, OAuth, bisnis tersimpan |
| Impor/contoh katalog | Owner | Getting started → pilih/unggah → validasi → katalog | V halaman, S controller | file salah, duplikat, rollback |
| Jual tunai | Kasir/owner | POS → pilih item → modal satuan → keranjang → pembayaran → struk | V sampai konfirmasi; S checkout | submit, struk baru, uang kurang/lebih |
| QRIS otomatis/manual/transfer | Kasir | POS → metode → pending/verifikasi → lunas/gagal | V pilihan metode, S callback | provider dan timeout nyata |
| Bon dan pelunasan | Kasir/owner | POS + pelanggan → piutang → detail order → pelunasan | V pelanggan/order, S controller | submit dan part payment |
| Draft/offline/sinkron | Kasir | simpan lokal → antrean → kirim ulang → hasil | V tombol/panel, S JS idempotency | browser offline, tab/reload, konflik server |
| Retur/refund/batal | Admin | detail order → pilih item/alasan → ledger/stok | V entry point, S service | aksi dan reversal nyata |
| Shift buka/tutup | Kasir/owner | POS → modal modal awal/akhir → selisih | V shift owner, S controller | kasir membuka/menutup dan selisih |
| Katalog/varian/kategori/promo | Manager/owner | daftar → form → preview → simpan | V form/list, S route | variasi dan promo aktif |
| Stok cepat/mutasi | Manager/owner | inventory → penyesuaian → riwayat | V list, S controller | adjustment submit |
| Pembelian/penerimaan | Manager/owner | PO → diterima sebagian/penuh → stok/HPP | V create, S detail/controller | PO fixture tidak ada |
| Hitung stok | Manager/owner | mulai → isi fisik → rekonsiliasi | V detail, S controller | submit dan race stock |
| Dapur/pengerjaan jasa | Staf | antrean → status progres → selesai | V empty, S controller | data nyata dan waktu tunggu |
| Laporan/ekspor/AI | Owner/manager sesuai paket | filter → analisis/unduh | V laporan, S ekspor | file unduhan dan AI Scale |
| Langganan/pencairan | Admin | billing/finance → invoice/permintaan → status | V ringkasan, S controller | provider, admin platform |

Tidak ada alur yang dianggap “lulus” hanya karena route atau tombol tersedia. Matriks state detail dan gate pengujian ada di `05-backlog-roadmap-pengujian.md`.

# Audit UI/UX GrowPOS — 4 Desember 2026

Audit ini menilai aplikasi web GrowPOS yang berjalan pada checkout lokal tanggal 4 Desember 2026. Sasaran desain: ruang kerja bisnis yang modern, tenang, mudah dipahami, dan cepat dipakai saat toko sibuk. Tahap discovery/proposal telah diikuti remediasi UI berdasarkan permintaan pengguna. Perubahan tidak mengubah kalkulasi bisnis, role, permission, isolasi tenant, atau integrasi pembayaran. Lihat [status implementasi dan verifikasi](07-status-implementasi.md).

## Baca berurutan

1. [Laporan audit dan temuan](02-laporan-audit.md)
2. [Inventaris halaman, komponen, alur, dan cakupan](01-inventaris-dan-cakupan.md)
3. [Usulan arsitektur informasi, alur, dan workspace per role](03-proposal-produk-dan-alur.md)
4. [Spesifikasi design system dan motion](04-design-system-dan-motion.md)
5. [Backlog, roadmap, dan strategi pengujian](05-backlog-roadmap-pengujian.md)
6. [Penggunaan skills dan batas audit](06-skills-dan-batas.md)
7. [Status implementasi dan verifikasi](07-status-implementasi.md)

## Artefak yang dapat diperiksa ulang

- [Inventaris 154 route](route-inventory.csv), [118 view](view-inventory.csv), dan [39 SKILL.md](skill-inventory.csv).
- [95 hasil pemuatan browser](evidence/runtime-pages.json) dan [hasil halaman detail/guest](evidence/runtime-secondary.json), dengan 104 screenshot di [`evidence/screenshots/`](evidence/screenshots/).
- [Interaksi POS, validasi, dan link detail](evidence/runtime-states.json), [ukuran sidebar, shortcut, dan target terlihat](evidence/runtime-interactions.json).
- [Perhitungan kontras token keterangan laporan](evidence/contrast-results.txt), dipadukan dengan pembacaan computed style browser.
- Skrip probe yang dipakai: [`probe.mjs`](evidence/probe.mjs), [`state-probe.mjs`](evidence/state-probe.mjs), [`secondary-probe.mjs`](evidence/secondary-probe.mjs), [`interaction-probe.mjs`](evidence/interaction-probe.mjs). URL lokal dan akun QA ada di skrip; hanya jalankan pada lingkungan QA lokal.

## Cara membaca tingkat keyakinan

**Teramati di browser** berarti perilaku atau tampilan benar-benar muncul pada sesi QA. **Teramati di source** berarti jalur program terlihat tetapi kondisi tertentu belum dijalankan. **Hipotesis** berarti keputusan desain perlu validasi pengguna atau perangkat. Screenshot aplikasi pada shell yang menggulir di dalam `main` menangkap viewport pertama; bagian di bawahnya ditelusuri lewat source dan alur browser, lalu dicatat sebagai batas bukti bila tidak dibuka.

Audit tidak menganggap dokumen desain/audit lama sebagai batas kreativitas. Dasar temuan adalah aplikasi yang berjalan dan source saat ini. Dokumen lama hanya membantu memahami istilah bisnis.

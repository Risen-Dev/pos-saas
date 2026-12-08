# Data demo lima jenis usaha GrowPOS

Jalankan setelah migrasi pada environment `local` atau `testing`:

```bash
GROWPOS_DEMO_PASSWORD='kata-sandi-demo-lokal' php artisan db:seed --class=GrowPosDemoSeeder
```

`php artisan db:seed` pada environment tersebut juga memanggil seeder ini. Seeder aman dijalankan ulang: tenant, akun, katalog, dan transaksi demo memakai kunci tetap. Jangan gunakan pada database produksi. Semua tenant memakai paket Growth aktif dan memiliki akun owner serta kasir. Kata sandi diambil dari `GROWPOS_DEMO_PASSWORD`; bila tidak diisi, seeder memakai nilai bawaan lokal yang ditampilkan di terminal.

| Jenis usaha | Owner | Skenario yang tersedia untuk diperiksa |
| --- | --- | --- |
| Retail / jual barang | `owner.toko@growpos.test` | Barang, stok rendah, satuan dus, harga bertingkat, penjualan pecahan, pembelian, opname |
| Dagang / kelontong / sembako | `owner.kelontong@growpos.test` | Sembako, beras 1,5 kg, harga grosir, satuan karung, stok rendah, pembelian, opname |
| Jasa / layanan | `owner.laundry@growpos.test` | Layanan per kg, antrean dan pekerjaan berjalan, tenggat layanan, barang tambahan, pembelian barang |
| Kuliner / kafe / restoran | `owner.kedai@growpos.test` | Menu, tambahan minuman, makan di tempat, nomor meja, pesanan dapur pada beberapa status |
| Usaha campuran | `owner.campuran@growpos.test` | Barang dan jasa dalam satu katalog serta satu transaksi, stok barang, pekerjaan jasa |

Akun kasir memakai alamat yang sama dengan owner dengan awalan `kasir.`. Contoh: `kasir.kelontong@growpos.test`. Setiap tenant juga memiliki pelanggan/member, pemasok, promo, shift terbuka dan tertutup, transaksi tunai dan non-tunai, transaksi belum lunas, catatan kas, serta data laporan. Data antar-tenant terpisah.

## Pemeriksaan kesiapan

1. Masuk sebagai owner setiap jenis usaha dan periksa menu yang muncul sesuai modul bisnisnya.
2. Buka katalog dan kasir; coba varian/tambahan untuk kuliner, satuan dan harga grosir untuk dagang, serta barang dan jasa bersama untuk usaha campuran.
3. Periksa antrean dapur pada kuliner dan progres pekerjaan pada jasa/campuran. Coba perpindahan status melalui UI.
4. Periksa stok, pembelian, opname, pelanggan, promo, shift, kas, dan laporan. Bandingkan transaksi lunas dengan transaksi belum lunas.
5. Masuk sebagai kasir untuk memeriksa batas akses operasional.

Seeder menyediakan kondisi awal untuk pemeriksaan manual. Keberadaan data tidak berarti setiap fitur telah lolos pengujian alurnya; catat hasil tiap langkah di atas saat mengevaluasi kesiapan rilis.

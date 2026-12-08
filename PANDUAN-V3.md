# Mejeng Auto v3 — pembaruan sesuai spesifikasi

## Cara memasang (Git Bash)
```
cp -r /c/xampp/htdocs/NAMA-FOLDER-EKSTRAK/mejeng-auto-v3/. /c/xampp/htdocs/mejeng-auto/
cd /c/xampp/htdocs/mejeng-auto
php artisan optimize:clear
php artisan migrate
php artisan db:seed --class=V3Seeder
php artisan servis:hitung-prediksi
php artisan serve
```
`V3Seeder` aman dijalankan berulang: mengisi spesifikasi/warna contoh, riwayat odometer, mutasi stok awal. Salin juga variabel WhatsApp dari `.env.example` ke file `.env` Anda.

Logo & favicon: taruh `public/images/logo.png` dan `public/images/favicon.png`, otomatis dipakai di semua halaman.

## Status per butir spesifikasi
| Butir | Status v3 |
|---|---|
| Web responsif | Sudah (v2) |
| WhatsApp Business API | **Ditambah**: driver `cloud` (Meta Cloud API) + `gateway` + `log`, atur lewat `.env` |
| Prediksi dari rata-rata km harian data historis | **Diperbaiki**: dihitung dari riwayat odometer (servis + pembaruan km); fallback estimasi manual |
| Katalog: spesifikasi, varian warna, estimasi harga | **Ditambah**: mesin, daya, torsi, penggerak, kursi, BBM, varian warna, estimasi cicilan |
| Simulasi kredit DP + angsuran | **Diperkuat**: tombol DP 10/20/30/40%, info persentase dan pokok pinjaman |
| Garasi digital + profil pelanggan | **Ditambah**: halaman Profil saya (nama, email, WhatsApp, persetujuan WA) |
| Booking dengan slot dan cabang | **Diperkuat**: sisa slot ditampilkan real-time, slot penuh dinonaktifkan |
| Dashboard prediksi, riwayat servis | Sudah, kini menampilkan km/hari dan sumber perhitungan |
| CRM: prospek, pelanggan, riwayat interaksi | **Ditambah**: daftar pelanggan terdaftar, detail, pencatatan interaksi, log perubahan status |
| Bengkel: antrean, WO, mekanik, km | **Ditambah**: papan antrean (nomor antrean, geser status 1 klik) |
| Inventaris: keluar-masuk, stok minimum, PO | **Ditambah**: log mutasi stok otomatis (WO, restok, PO diterima) |
| CMS: banner, harga, artikel | **Ditambah**: ubah harga cepat, halaman berita publik (`/berita`) dengan baca artikel |
| Mesin kalkulasi prediksi berkelanjutan | **Ditambah**: job per jam `servis:hitung-prediksi` + hitung ulang tiap km/WO berubah |
| Auto-reminder H-14, H-7 | **Ditambah**: tahap H-14, H-7, H-0, sekali per tahap per siklus servis; hormati opt-in |
| Dashboard eksekutif real-time | **Ditambah**: KPI hari ini + grafik 14 hari, diperbarui tiap 30 detik |
| Laporan: retensi, perputaran inventaris, ekspor | **Ditambah**: rasio retensi, pelanggan berulang, perputaran per item, ekspor CSV (Excel) + cetak PDF |

## Konfigurasi WhatsApp Business API (driver `cloud`)
1. Siapkan akun Meta Business, nomor WhatsApp Business, dan token akses permanen.
2. Isi `.env`: `WA_DRIVER=cloud`, `WA_TOKEN`, `WA_PHONE_ID`.
3. Pesan yang dikirim bisnis lebih dulu wajib memakai template yang sudah disetujui Meta. Buat template (kategori Utility, bahasa Indonesia) dengan 4 parameter, contoh isi:
   `Halo {{1}}, kendaraan {{2}} diperkirakan perlu servis pada {{3}}. Silakan booking servis di {{4}} agar mobil tetap prima.`
   Lalu isi `WA_TEMPLATE=nama_template` dan `WA_TEMPLATE_LANG=id`. Urutan parameter: nama, kendaraan+plat, tanggal, tautan booking.
4. Uji: `php artisan servis:pengingat`. Hasil tampil di Notifikasi pelanggan (status terkirim/gagal/simulasi). Untuk uji ulang, hapus baris di tabel `reminder_logs`.
5. Jadwal otomatis memerlukan `php artisan schedule:run` tiap menit (cron / Task Scheduler).

## Batasan yang perlu diketahui
- Integrasi WhatsApp Business API belum diuji dengan akun Meta nyata. Periksa status `gagal` di Notifikasi dan log Laravel bila ada penolakan.
- "Real-time" memakai pembaruan berkala 30 detik, bukan koneksi langsung (websocket).
- Ekspor berupa CSV yang dibuka di Excel, ditambah cetak ke PDF dari browser. Format .xlsx asli belum ada.
- Rasio retensi = pelanggan yang servis di periode sebelumnya dan kembali di periode ini. Perputaran inventaris = jumlah keluar dibagi rata-rata stok.
- Spesifikasi kendaraan contoh hanya data awal; ganti dengan data resmi di Manajemen CMS.

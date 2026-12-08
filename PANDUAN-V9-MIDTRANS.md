# v9 — Pembayaran Midtrans (servis & pembelian mobil)

## Pasang
```
cp -r /c/xampp/htdocs/NAMA-FOLDER-EKSTRAK/mejeng-auto-v9/. /c/xampp/htdocs/mejeng-auto/
cd /c/xampp/htdocs/mejeng-auto
php artisan optimize:clear
php artisan migrate
```
Pasang setelah v8. Lalu Ctrl+F5.

## Konfigurasi Midtrans (Sandbox)
1. Daftar di dashboard Midtrans (mode Sandbox), buka Settings -> Access Keys, salin Server Key dan Client Key.
2. Isi `.env`:
```
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxx
MIDTRANS_IS_PRODUCTION=false
BOOKING_FEE=5000000
```
3. `php artisan config:clear`.
4. Webhook: di dashboard Midtrans, Settings -> Configuration -> Payment Notification URL, isi `https://DOMAIN-PUBLIK/midtrans/notification`. Di komputer lokal gunakan tunnel (ngrok / Cloudflare Tunnel). Tanpa webhook, tombol "Cek status" dan penutupan popup Snap tetap menyinkronkan status.

## Alur
- Servis: admin mengubah WO menjadi selesai -> tagihan otomatis -> pelanggan menerima tautan /bayar/{token} (portal Tagihan, dashboard, atau WhatsApp). Status "diambil" baru bisa dipilih setelah lunas (online atau tunai di kasir).
- Beli mobil: di halaman detail unit pilih Kredit/Tunai -> "Pesan & bayar tanda jadi" -> bayar lewat Midtrans -> unit berstatus "dipesan". Admin bisa membuat tagihan DP/pelunasan dari halaman prospek (tab Pembayaran).

## Uji di sandbox
Kartu sukses: 4811 1111 1111 1114, CVV 123, kedaluwarsa bulan/tahun masa depan, OTP/3DS 112233. Virtual Account dan QRIS diuji lewat Midtrans Simulator.

## Catatan
- Batas nominal tiap metode berbeda; tagihan manual dibatasi Rp 500.000.000. Untuk DP/pelunasan mobil bernilai besar, gunakan transfer langsung lalu "Catat tunai" (minta kata sandi admin).
- Produksi: ganti ke Server/Client Key production dan MIDTRANS_IS_PRODUCTION=true setelah akun disetujui Midtrans.

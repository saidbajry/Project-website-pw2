# v5 — Kirim WhatsApp dari CRM + template teks per mobil

Pasang (Git Bash):
```
cp -r /c/xampp/htdocs/NAMA-FOLDER-EKSTRAK/mejeng-auto-v5/. /c/xampp/htdocs/mejeng-auto/
cd /c/xampp/htdocs/mejeng-auto
php artisan optimize:clear
php artisan migrate
php artisan db:seed --class=V4Seeder
```
Opsional di .env: WA_ADMIN_NUMBER=0812xxxxxxx (nomor admin yang menerima pemberitahuan prospek baru).
Mode kirim lewat API mengikuti WA_DRIVER (log / gateway / cloud). Tombol 'Buka di WhatsApp' tidak butuh API.
Catatan Meta Cloud API: teks bebas hanya terkirim ke nomor yang menghubungi Anda dalam 24 jam terakhir.

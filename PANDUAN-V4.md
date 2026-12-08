# Mejeng Auto v4 — desain hitam-putih glassmorphism

Pasang (Git Bash):
```
cp -r /c/xampp/htdocs/NAMA-FOLDER-EKSTRAK/mejeng-auto-v4/. /c/xampp/htdocs/mejeng-auto/
cd /c/xampp/htdocs/mejeng-auto
php artisan optimize:clear
php artisan serve
```
Tidak ada migrasi baru. Setelah itu tekan Ctrl+F5 di browser.

Foto hero beranda (opsional): simpan `public/images/hero.jpg` (landscape, min. 1920 px). Logo: `public/images/logo.png`. Favicon: `public/images/favicon.png`.
Tombol bulat di kanan atas / sidebar mengganti tema terang atau gelap (tersimpan di perangkat).
File lama `public/css/app.css`, `public/css/v3.css`, `public/js/app.js`, `public/js/v3.js` tidak dipakai lagi dan boleh dihapus.

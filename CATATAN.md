# v8 — inventaris & PO lengkap, login baru, laporan ringkas, validasi sensitif
cp -r /c/xampp/htdocs/NAMA-FOLDER-EKSTRAK/mejeng-auto-v8/. /c/xampp/htdocs/mejeng-auto/
cd /c/xampp/htdocs/mejeng-auto
php artisan optimize:clear
php artisan migrate
Lalu Ctrl+F5. Pasang setelah v7.

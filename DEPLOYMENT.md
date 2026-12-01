# Panduan Deploy AlamKu

Dokumen ini menjelaskan cara memasang AlamKu di server produksi dengan aman.
Ikuti berurutan — beberapa langkah bersifat wajib dan bila dilewati akan
membuka celah keamanan.

---

## 1. Persyaratan server

| Komponen | Keterangan |
| --- | --- |
| PHP | 8.3 atau lebih baru |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `openssl`, `tokenizer`, `xml`, `ctype`, `json` |
| Basis data | MySQL 8 / MariaDB 10.4+ |
| Web server | Apache 2.4 atau Nginx |
| Composer | 2.x |
| Node.js | 20+ (hanya untuk membangun aset, opsional) |

---

## 2. Wajib: arahkan document root ke `public/`

Ini langkah **paling penting**. Bila document root diarahkan ke akar proyek,
berkas `.env` dan kredensial basis data dapat diunduh siapa pun.

### Apache

```apache
<VirtualHost *:443>
    ServerName domain-anda.com
    DocumentRoot /var/www/alamku/public

    <Directory /var/www/alamku/public>
        AllowOverride All
        Require all granted
    </Directory>

    SSLEngine on
    SSLCertificateFile    /etc/ssl/certs/domain.crt
    SSLCertificateKeyFile /etc/ssl/private/domain.key
</VirtualHost>
```

### Nginx

```nginx
server {
    listen 443 ssl http2;
    server_name domain-anda.com;
    root /var/www/alamku/public;

    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Pastikan PHP tidak dapat mengeksekusi berkas di folder unggahan:

```nginx
location ^~ /uploads/ {
    location ~ \.php$ { deny all; }
}
```

---

## 3. Unggah kode dan pasang dependensi

```bash
cd /var/www/alamku
git pull origin main

composer install --no-dev --optimize-autoloader
```

Jangan jalankan `npm run build` kecuali Anda mengubah aset Vite. CSS dan JS
aplikasi ini disajikan langsung dari `public/css` dan `public/js`.

---

## 4. Konfigurasi lingkungan

```bash
cp .env.production.example .env
php artisan key:generate
```

Sunting `.env`, minimal isi:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.com
APP_LOCALE=id

DB_CONNECTION=mysql
DB_DATABASE=alamku
DB_USERNAME=alamku
DB_PASSWORD=...

SESSION_SECURE_COOKIE=true

MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_USERNAME=...
MAIL_PASSWORD=...
```

> `APP_DEBUG=false` wajib. Bila `true`, stack trace dan isi `.env` bisa
> terlihat pengunjung saat terjadi galat.

---

## 5. Migrasi basis data

```bash
php artisan migrate --force
```

**Jangan jalankan `php artisan db:seed` di produksi.** Seeder membuat akun
demo dengan kata sandi `password`, termasuk akun admin.

Setelah migrasi, buat akun admin pertama secara manual:

```bash
php artisan tinker
```

```php
App\Models\User::create([
    'name' => 'Admin AlamKu',
    'email' => 'admin@domain-anda.com',
    'password' => 'kata-sandi-kuat-anda',
    'role' => 'admin',
]);
```

Hapus akun demo bila pernah ter-seed:

```bash
php artisan tinker
```

```php
App\Models\User::where('email', 'like', '%@alamku.test')->delete();
```

---

## 6. Izin folder

```bash
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

mkdir -p public/uploads
chown -R www-data:www-data public/uploads
chmod -R 775 public/uploads
```

Folder `public/uploads` menyimpan foto unggahan. Folder ini **tidak ikut Git**,
jadi wajib dibuat di setiap server dan harus **persisten** (bukan penyimpanan
sementara). Untuk skala besar, pindahkan unggahan ke object storage.

---

## 7. Optimasi

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

Setiap kali `.env` berubah, jalankan ulang `php artisan config:cache`.

---

## 8. Daftar periksa keamanan

- [ ] Document root mengarah ke `public/`, bukan akar proyek.
- [ ] `APP_DEBUG=false` dan `APP_ENV=production`.
- [ ] `.env` tidak dapat diakses lewat browser (uji: `/ .env` harus 404).
- [ ] Kotak akun demo tidak tampil di halaman masuk (otomatis hilang saat `APP_ENV=production`).
- [ ] Akun demo `@alamku.test` sudah dihapus dari basis data.
- [ ] Rate limit aktif: `POST /masuk` 5 percobaan per menit, `POST /daftar` 3 per menit.
- [ ] HTTPS aktif dan `SESSION_SECURE_COOKIE=true`.
- [ ] `composer audit` bersih dari advisory.
- [ ] Folder `public/uploads` writable tetapi tidak dapat mengeksekusi PHP.
- [ ] Backup basis data terjadwal.

---

## 9. Verifikasi setelah deploy

```bash
# Kesehatan aplikasi
curl -I https://domain-anda.com/up

# Pastikan .env tidak terbuka
curl -I https://domain-anda.com/.env
```

Keduanya: `/up` harus **200**, `/.env` harus **403 atau 404**.

Uji manual:

1. Buka beranda, daftar program, dan halaman dampak.
2. Masuk sebagai admin, buat satu proyek percobaan.
3. Daftar sebagai donatur baru, lakukan adopsi.
4. Cek kuitansi dan halaman dampak.

---

## 10. Perawatan berkala

```bash
# Perbarui dependensi dan periksa celah keamanan
composer update
composer audit

# Bersihkan cache setelah pembaruan
php artisan optimize:clear
php artisan optimize
```

Backup harian yang disarankan:

```bash
mysqldump -u alamku -p alamku | gzip > /backup/alamku-$(date +%F).sql.gz
tar -czf /backup/uploads-$(date +%F).tar.gz public/uploads
```

---

## 11. Catatan penting

- **Pembayaran masih simulasi.** Tidak ada payment gateway sungguhan; pesanan
  langsung berstatus terkonfirmasi. Jangan terima dana nyata sebelum
  mengintegrasikan gateway dan memverifikasi callback.
- **Belum ada alur lupa kata sandi.** Siapkan prosedur reset manual lewat
  `php artisan tinker` sampai fitur tersebut dibuat.
- **Rate limit berbasis IP.** Bila situs berada di balik proxy atau CDN,
  atur `TrustProxies` agar IP pengunjung terbaca benar.

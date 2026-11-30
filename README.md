# AlamKu

Platform konservasi hutan yang membuat adopsi pohon bisa **dilacak dan diuji**. Donatur mengadopsi bibit, setiap bibit dipetakan ke kode pohon, dan mitra tani mengirim laporan lapangan yang diverifikasi admin sebelum tayang ke publik.

Dibangun dengan Laravel 13 dan PHP 8.3+, tanpa framework CSS eksternal — seluruh tampilan memakai CSS buatan sendiri di `public/css`.

---

## Daftar Isi

- [Fitur](#fitur)
- [Skema Adopsi](#skema-adopsi)
- [Teknologi](#teknologi)
- [Persyaratan](#persyaratan)
- [Instalasi](#instalasi)
- [Akun Demo](#akun-demo)
- [Struktur Proyek](#struktur-proyek)
- [Alur Data](#alur-data)
- [Pengujian](#pengujian)
- [Format Kode](#format-kode)
- [Alur Kerja Git](#alur-kerja-git)
- [Catatan Deploy](#catatan-deploy)
- [Lisensi](#lisensi)

---

## Fitur

### Halaman publik

| Halaman | Rute | Isi |
| --- | --- | --- |
| Beranda | `/` | Hero, statistik, program konservasi, kampanye karhutla, penjelasan tiga peran |
| Program | `/program` | Daftar program dengan pencarian (nama, jenis pohon, lokasi, kelompok tani) |
| Detail program | `/program/{id}` | Cerita program, lokasi & koordinat, sisa kuota, form adopsi |
| Dampak | `/dampak` | Statistik dampak, kartu program, laporan lapangan terverifikasi, transparansi dana |
| Masuk / Daftar | `/masuk`, `/daftar` | Autentikasi donatur & mitra tani |

Navbar publik berperilaku dua keadaan: **menyatu dengan kartu hero** saat halaman di atas, lalu berubah menjadi **pill mengambang** setelah digulir ±5px.

### Ruang Donatur (`/akun`)

- Ringkasan adopsi, jumlah pohon, total kontribusi (hanya pesanan terkonfirmasi).
- Riwayat pesanan dan kuitansi lengkap: rincian bibit, harga per bibit, alokasi dana.
- Kode pohon yang bisa dicocokkan dengan laporan lapangan.
- Ubah profil dan kata sandi.

### Ruang Tani / Mitra (`/mitra`)

- Dasbor ringkasan proyek, pohon, laporan, dan donasi masuk.
- **Pengajuan proyek baru** — status awal `draf`, menunggu verifikasi admin; bisa membuat lokasi hutan baru langsung dari form.
- Kelola status pohon (belum ditanam, tumbuh baik, perlu penyulaman, mati) beserta tanggal tanam dan koordinat.
- Buat & sunting laporan lapangan (status `draft` sampai diverifikasi admin).
- Rincian dana proyek: memakai alokasi manual admin bila ada, atau diturunkan otomatis dari donasi terkonfirmasi.

### Ruang Admin (`/admin`)

- Dasbor statistik dan pintasan modul.
- CRUD untuk 11 modul: proyek, pohon, pesanan adopsi, laporan lapangan, kelompok tani, lokasi hutan, jenis pohon, alokasi dana, pembayaran, foto geotag, log perubahan.
- Verifikasi laporan lapangan (`draft` → `terverifikasi`) dan verifikasi kelompok tani.

---

## Skema Adopsi

Harga per bibit mengikuti kolom `proyek.biaya_per_bibit`, dengan lantai transaksi **Rp 50.000**.

### Program konservasi

Dua cara berdonasi:

1. **Paket** — Starter (2 bibit), Growth (5), Forest (10), Guardian (25), Rimba (50), Lanskap (100), dikali jumlah paket 1–10.
2. **Nominal bebas** — minimum Rp 50.000, maksimum Rp 100.000.000.

```text
jumlah_bibit = floor(nominal ÷ biaya_per_bibit)
sisa         = nominal − (jumlah_bibit × biaya_per_bibit)
```

Sisa pembulatan dicatat sebagai dukungan operasional, bukan dihilangkan. Kuota dikunci dengan `lockForUpdate()` agar dua donatur yang membayar bersamaan tidak melampaui kuota.

### Kampanye karhutla

Ditandai dengan `proyek.tipe_program = 'karhutla'`. Berbeda dari konservasi:

- **Hanya menerima donasi nominal** — pilihan paket dan kuantitas disembunyikan serta ditolak di server.
- **Opsi donasi relawan** — centang "semua untuk operasional relawan" untuk menyalurkan seluruh dana ke konsumsi, air, tenaga kerja, dan transportasi, tanpa bibit (`jumlah_bibit = 0`).
- **Profil alokasi berbeda**, memuat pos **Operasional relawan** (35%).

### Alokasi dana

| Pos | Konservasi | Karhutla |
| --- | --- | --- |
| Bibit dan penanaman | 50% | 35% |
| Operasional relawan | — | 35% |
| Pemeliharaan pohon | 20% | 15% |
| Operasional mitra | 15% | — |
| Pengembangan website | 10% | 10% |
| Dana cadangan | 5% | 5% |

Sisa pembulatan selalu dimasukkan ke pos terakhir sehingga total rupiah selalu sama dengan nilai transaksi.

### Pembayaran

Tiga kanal tersedia: **QRIS**, **M-Banking** (BCA, BRI, BNI, Mandiri, CIMB Niaga), dan **E-Wallet** (GoPay, OVO, DANA, ShopeePay, LinkAja).

> ⚠️ **Pembayaran masih simulasi.** Tidak ada payment gateway sungguhan; pesanan langsung berstatus `terkonfirmasi` setelah form dikirim. Nomor rekening dan nomor HP disamarkan pada kuitansi.

---

## Teknologi

| Bagian | Keterangan |
| --- | --- |
| Framework | Laravel 13.17 |
| Bahasa | PHP 8.3+ (diuji pada 8.5) |
| Basis data | MySQL (SQLite juga bisa untuk pengujian) |
| Tampilan | Blade + CSS/JS vanilla di `public/` |
| Pengujian | PHPUnit 12 |
| Formatter | Laravel Pint (PHP), Prettier (JS/CSS) |

Catatan: aset CSS/JS **tidak** melewati Vite. File disajikan langsung dari `public/css` dan `public/js`, sehingga `npm run build` tidak wajib untuk menjalankan aplikasi. Vite hanya dipakai `welcome.blade.php` bawaan Laravel yang tidak dipakai aplikasi ini.

---

## Persyaratan

- PHP 8.3 atau lebih baru dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `gd`/`imagick`
- Composer 2
- MySQL 5.7+ / MariaDB 10.3+ (atau SQLite untuk mencoba cepat)
- Node.js 20+ (opsional, hanya untuk formatter)

---

## Instalasi

```bash
# 1. Ambil kode
git clone <url-repositori> project-AlamKu
cd project-AlamKu

# 2. Dependensi
composer install

# 3. Konfigurasi
cp .env.example .env
php artisan key:generate
```

Sunting `.env`:

```env
APP_NAME=AlamKu
APP_URL=http://127.0.0.1:8000
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=alamku
DB_USERNAME=root
DB_PASSWORD=
```

```bash
# 4. Basis data + data demo
php artisan migrate
php artisan db:seed

# 5. Jalankan
php artisan serve
```

Buka <http://127.0.0.1:8000>.

Hasil `db:seed`: **8 pengguna**, **7 proyek** (3 konservasi + 4 karhutla), lengkap dengan lokasi, kelompok tani, pesanan, pohon, dan satu laporan terverifikasi.

> Folder `public/uploads` harus ada dan writable oleh web server. Folder ini tidak ikut Git.

---

## Akun Demo

Semua akun memakai kata sandi **`password`**.

| Peran | Email | Dasbor |
| --- | --- | --- |
| Admin | `admin@alamku.test` | `/admin` |
| Donatur | `donatur@alamku.test` | `/akun` |
| Mitra tani | `mitra@alamku.test` | `/mitra` |
| Mitra karhutla | `mitra.kalimantan@alamku.test` | `/mitra` |
| Mitra karhutla | `mitra.sumatera@alamku.test` | `/mitra` |
| Mitra karhutla | `mitra.sulawesi@alamku.test` | `/mitra` |
| Mitra karhutla | `mitra.papua@alamku.test` | `/mitra` |

Halaman login menampilkan kotak kredensial demo. **Hapus kotak ini sebelum dipakai publik** (lihat [Catatan Deploy](#catatan-deploy)).

---

## Struktur Proyek

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php          Autentikasi & registrasi mitra/donatur
│   │   ├── HomeController.php          Beranda publik
│   │   ├── ProgramController.php       Daftar & detail program, pencarian
│   │   ├── ImpactController.php        Halaman dampak & rekap alokasi
│   │   ├── DonaturController.php       Adopsi, kuitansi, profil donatur
│   │   ├── MitraController.php         Proyek, pohon, laporan, profil mitra
│   │   ├── AdminController.php         Dasbor admin
│   │   ├── CrudController.php          Basis CRUD generik admin
│   │   └── *Controller.php             11 modul CRUD admin
│   └── Middleware/EnsureRole.php       Pembatas akses berbasis peran
├── Models/                             12 model Eloquent
└── Support/
    ├── AdoptionPackage.php             Paket, harga, alokasi dana
    ├── PaymentMethod.php               Kanal pembayaran & bank/wallet
    └── RoleHome.php                    Pemetaan peran → dasbor

database/
├── migrations/                         19 migrasi
└── seeders/
    ├── DatabaseSeeder.php
    ├── DemoDataSeeder.php              Data konservasi & akun demo
    └── KarhutlaFundraisingSeeder.php   4 kampanye karhutla + mitra

public/
├── css/
│   ├── alamku.css                      Token desain & komponen inti
│   ├── portal.css                      Gaya ruang kerja
│   └── pages/                          Gaya per halaman
└── js/                                 adoption.js, navbar.js, user-menu.js

resources/views/
├── layouts/                            site, auth, portal, app
├── program/  impact.blade.php  home.blade.php
├── portal/                             donatur/ dan mitra/
├── admin/   auth/   crud/
└── partials/

tests/
├── Feature/                            Alur peran, donasi, konten publik
└── Unit/                               Logika paket & alokasi
```

### Model utama

`User`, `KelompokTani`, `LokasiHutan`, `JenisPohon`, `Proyek`, `PesananAdopsi`, `Pembayaran`, `Pohon`, `LaporanLapangan`, `FotoGeotag`, `AlokasiDana`, `LogPerubahan`.

---

## Alur Data

```text
1. Donatur memilih program
        │
        ▼
2. Pesanan adopsi  ──►  Pembayaran (simulasi, langsung terkonfirmasi)
        │
        ▼
3. Pohon dibuat otomatis dengan kode unik
   (mis. CKL-MHN-001) — satu pohon per bibit
        │
        ▼
4. Mitra menanam & mengirim laporan lapangan (status: draft)
        │
        ▼
5. Admin memverifikasi laporan (status: terverifikasi)
        │
        ▼
6. Laporan tayang di /dampak, donatur mencocokkan kode pohon
```

**Aturan integritas yang dijaga:**

- Kode pohon memakai prefix proyek (`kode_prefix`) atau diturunkan dari nama lokasi + jenis pohon.
- Proyek, donatur, dan pesanan pada data pohon harus saling cocok.
- Status pohon `belum_ditanam` otomatis mengosongkan tanggal tanam, latitude, dan longitude — berlaku untuk mitra maupun admin.
- Laporan draf tidak pernah tayang di halaman publik.
- Program berstatus `draf`/`nonaktif` mengembalikan 404; `selesai` tetap bisa dilihat sebagai bukti hasil tetapi tidak menerima adopsi baru.
- Statistik publik hanya menghitung pesanan `terkonfirmasi` dan laporan `terverifikasi`.

---

## Pengujian

```bash
php artisan test
```

Saat ini **72 test, 321 assertion** — semuanya lulus.

| Berkas | Cakupan |
| --- | --- |
| `RoleSeparationTest` | Setiap peran hanya bisa mengakses ruangnya sendiri |
| `KarhutlaDonationTest` | Nominal-only, donasi relawan tanpa bibit, alokasi relawan |
| `MitraProjectCreationTest` | Pengajuan proyek mitra & lokasi baru |
| `MitraAndAdminFeaturesTest` | Status pohon, verifikasi laporan, konsistensi admin |
| `PublicContentIntegrityTest` | Pencarian, laporan terverifikasi, alokasi, foto unggahan |
| `DonaturSummaryTest` | Pesanan batal tidak dihitung, proyek selesai |
| `PublicLayoutTest` | Navbar, ambang scroll, keseragaman hero |
| `AdoptionPackageTest` | Perhitungan bibit, sisa, dan persentase alokasi |

Menjalankan sebagian:

```bash
php artisan test --filter=KarhutlaDonationTest
```

---

## Format Kode

```bash
# PHP — Laravel Pint
vendor/bin/pint
vendor/bin/pint --test      # hanya memeriksa

# JS & CSS — Prettier (4 spasi, kutip tunggal, 120 kolom)
npx prettier --write public/js public/css
```

Konfigurasi Prettier ada di `.prettierrc.json`; berkas Blade sengaja dikecualikan dari formatter otomatis.

---

## Alur Kerja Git

- **`main`** — branch utama/presentasi. Semua fitur dan perbaikan digabung ke sini.
- **`pengguna`** — branch integrasi, disinkronkan dengan `main`.
- **`fitur/*`** dan **`perbaikan/*`** — branch kerja per topik, digabung lewat merge commit.

```bash
git checkout -b fitur/nama-fitur
# ...kerjakan...
php artisan test && vendor/bin/pint
git commit -m "deskripsi singkat"
git checkout main
git merge --no-ff fitur/nama-fitur
git push origin main
```

Commit backend dan frontend dipisah agar riwayat mudah dibaca.

---

## Catatan Deploy

Sebelum dipakai publik, selesaikan hal berikut:

**Wajib**

1. **Arahkan document root ke `public/`** — bukan ke akar proyek. Tanpa ini, `.env` bisa diunduh dan kredensial basis data bocor.
2. **Hapus kotak akun demo** di `resources/views/auth/login.blade.php`.
3. **Jangan jalankan `db:seed` di produksi** — seeder membuat admin dengan kata sandi `password`.
4. **Tambahkan rate limit** pada `POST /masuk` dan `POST /daftar` (saat ini belum ada).
5. **Perbarui dependensi** — `composer audit` masih melaporkan advisory pada `symfony/http-kernel`, `symfony/mailer`, dan `symfony/routing`. Jalankan `composer update`.

**Konfigurasi produksi**

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda
APP_LOCALE=id          # agar nama bulan tampil dalam bahasa Indonesia
DB_CONNECTION=mysql
SESSION_SECURE_COOKIE=true
MAIL_MAILER=smtp
MAIL_HOST=... MAIL_USERNAME=... MAIL_PASSWORD=...
```

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

**Perlu diperhatikan**

- `public/uploads` dan `storage/` harus writable dan **persisten** (bukan penyimpanan sementara). Pertimbangkan memindahkan unggahan ke object storage.
- Belum ada alur "lupa kata sandi"; siapkan prosedur reset manual atau tambahkan fitur tersebut.
- Pembayaran masih simulasi. Untuk dana nyata, integrasikan payment gateway dan verifikasi callback.

---

## Lisensi

Proyek ini memakai lisensi MIT, mengikuti kerangka Laravel.

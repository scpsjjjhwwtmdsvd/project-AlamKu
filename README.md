# AlamKu

**Adopsi satu pohon, ikuti pertumbuhannya.**

AlamKu adalah platform konservasi hutan berbasis web. Donatur mengadopsi bibit, setiap bibit dipetakan ke kode pohon yang unik, dan mitra tani mengirim laporan lapangan yang diverifikasi admin sebelum tayang ke publik.

Prinsipnya sederhana: **setiap rupiah tercatat, setiap bibit punya kode, setiap laporan diperiksa.** Donatur bisa mencocokkan kode pohon di kuitansi dengan laporan yang muncul di halaman Dampak.

## Fitur

- **Adopsi paket** — Starter (2 bibit), Growth (5), Forest (10), Guardian (25), Rimba (50), Lanskap (100), bisa dikali 1–10 paket. Harga mengikuti biaya per bibit tiap proyek.
- **Nominal bebas** — minimum Rp 50.000. Jumlah bibit dihitung otomatis `floor(nominal ÷ biaya per bibit)`, sisanya dicatat sebagai dukungan operasional.
- **Kampanye karhutla** — khusus donasi nominal, tanpa paket. Ada opsi menyalurkan seluruh dana ke operasional relawan (konsumsi, air, tenaga kerja, transportasi) tanpa bibit.
- **Kode pohon** — setiap bibit yang diadopsi otomatis mendapat kode unik seperti `CKL-MHN-001`, berprefix sesuai proyek.
- **Laporan lapangan** — mitra mencatat kondisi pohon (sehat, perlu perawatan, kritis) beserta tinggi, diameter, tanggal, dan koordinat. Status awal draf, baru tayang setelah diverifikasi admin.
- **Transparansi dana** — alokasi per pos ditampilkan dalam persen dan rupiah, baik untuk program konservasi maupun karhutla.
- **Tiga peran terpisah** — Donatur (`/akun`), Mitra tani (`/mitra`), Admin (`/admin`), masing-masing dengan ruang kerjanya sendiri.
- **Pengajuan proyek mitra** — mitra bisa mengusulkan proyek baru (status draf) sekaligus membuat lokasi hutan baru dari satu form.
- **Halaman Dampak publik** — statistik, kartu program, laporan terverifikasi, dan rincian alokasi dana terbuka untuk umum.
- **Pembayaran simulasi** — QRIS, M-Banking (BCA, BRI, BNI, Mandiri, CIMB Niaga), dan E-Wallet (GoPay, OVO, DANA, ShopeePay, LinkAja). Nomor rekening dan HP disamarkan di kuitansi.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.3 |
| Frontend | Blade, CSS & JS vanilla di `public/` |
| Database | MySQL (SQLite in-memory untuk testing) |
| Testing | PHPUnit 12 |
| Formatter | Laravel Pint (PHP), Prettier (JS/CSS) |

CSS dan JS tidak melewati Vite — file disajikan langsung dari `public/css` dan `public/js`, jadi `npm run build` tidak wajib untuk menjalankan aplikasi.

## Cara Kerja Singkat

1. Donatur memilih program, lalu menentukan paket atau nominal.
2. Pesanan dibuat dan pembayaran dikonfirmasi (masih simulasi).
3. Sistem membuat satu pohon per bibit, lengkap dengan kode unik berprefix proyek.
4. Mitra menanam, memperbarui status pohon, dan mengirim laporan lapangan sebagai draf.
5. Admin memverifikasi laporan; setelah itu laporan tampil di `/dampak` dan bisa dicocokkan dengan kuitansi donatur.

## Persiapan

- PHP 8.3+ dan Composer
- MySQL berjalan (Laragon/XAMPP), sudah buat database `alamku`
- Node.js dan npm (opsional, hanya untuk formatter)

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
```

Isi `.env` minimal:

- `DB_DATABASE=alamku`
- `APP_TIMEZONE=Asia/Jakarta`

Seeder menghasilkan **8 pengguna**, **7 proyek** (3 konservasi + 4 karhutla), lengkap dengan lokasi, kelompok tani, pesanan, pohon, dan satu laporan terverifikasi.

Pastikan `public/uploads` ada dan writable oleh web server. Folder ini tidak ikut Git.

## Akun Demo

Semua akun memakai kata sandi `password`.

| Peran | Email |
|---|---|
| Admin | `admin@alamku.test` |
| Donatur | `donatur@alamku.test` |
| Mitra tani | `mitra@alamku.test` |
| Mitra karhutla | `mitra.kalimantan@alamku.test`, `mitra.sumatera@alamku.test`, `mitra.sulawesi@alamku.test`, `mitra.papua@alamku.test` |

## Menjalankan

```bash
php artisan serve
```

Buka <http://127.0.0.1:8000>.

Navbar publik berperilaku dua keadaan: menyatu dengan kartu hero saat halaman di atas, lalu menjadi pill mengambang setelah digulir ±5px.

## Testing

```bash
php artisan test
```

Saat ini **72 test, 321 assertion.** Tes memakai SQLite in-memory, jadi tidak butuh koneksi MySQL.

Cakupan utama:

- `RoleSeparationTest` — setiap peran hanya bisa mengakses ruangnya sendiri
- `KarhutlaDonationTest` — nominal-only, donasi relawan tanpa bibit, alokasi relawan
- `PublicContentIntegrityTest` — pencarian, laporan terverifikasi, foto unggahan
- `MitraAndAdminFeaturesTest` — status pohon, verifikasi laporan, konsistensi data
- `PublicLayoutTest` — navbar, ambang scroll, keseragaman hero

Menjalankan sebagian: `php artisan test --filter=KarhutlaDonationTest`

## Struktur Penting

```
app/Support/AdoptionPackage.php   Paket, harga per bibit, alokasi dana
app/Support/PaymentMethod.php     Kanal pembayaran, bank, e-wallet
app/Support/RoleHome.php          Pemetaan peran → dasbor
app/Http/Controllers/             Donatur, Mitra, Admin, Program, Impact
app/Http/Controllers/CrudController.php  Basis CRUD generik 11 modul admin
database/seeders/DemoDataSeeder.php          Data konservasi & akun demo
database/seeders/KarhutlaFundraisingSeeder.php  4 kampanye karhutla
public/css/pages/                 Gaya per halaman
public/js/adoption.js             Logika form adopsi & checkout
```

## Alur Data

```
Donatur memilih program
      │
      ▼
Pesanan adopsi ──► Pembayaran (simulasi, langsung terkonfirmasi)
      │
      ▼
Pohon dibuat otomatis + kode unik (CKL-MHN-001)
      │
      ▼
Mitra menanam & mengirim laporan (draft)
      │
      ▼
Admin memverifikasi ──► tayang di /dampak
```

Aturan yang dijaga sistem:

- Proyek, donatur, dan pesanan pada data pohon harus saling cocok.
- Status pohon `belum_ditanam` otomatis mengosongkan tanggal tanam dan koordinat.
- Laporan draf tidak pernah tayang di halaman publik.
- Proyek `draf`/`nonaktif` mengembalikan 404; proyek `selesai` tetap bisa dilihat tetapi tidak menerima adopsi baru.
- Statistik publik hanya menghitung pesanan `terkonfirmasi` dan laporan `terverifikasi`.

## Keamanan

- Jangan pernah commit `.env` — kredensial database dan kunci aplikasi bersifat rahasia.
- Unggahan gambar divalidasi sebagai `image` maksimal 4 MB, dan ekstensi berkas diambil dari MIME asli, bukan nama kiriman pengguna.
- Setiap route ruang kerja dijaga middleware `auth` + `role`, sehingga donatur tidak bisa membuka halaman mitra maupun admin.
- Kuota bibit dikunci dengan `lockForUpdate()` agar dua donatur yang membayar bersamaan tidak melampaui kuota.
- Nomor rekening dan nomor HP disamarkan pada kuitansi.
- Sebelum dipakai publik: arahkan document root ke `public/`, hapus kotak akun demo di halaman login, dan jangan jalankan `db:seed` di produksi.

## Kontribusi

- `main` adalah branch utama; semua fitur dan perbaikan digabung ke sini.
- `pengguna` adalah branch integrasi yang disinkronkan dengan `main`.
- Kerjakan fitur di branch `fitur/*` dan perbaikan di `perbaikan/*`, lalu merge ke `main`.
- Commit backend dan frontend dipisah agar riwayat mudah dibaca.

Ikuti format kode sebelum commit:

```bash
./vendor/bin/pint
npx prettier --write public/js public/css
```

## Lisensi

MIT

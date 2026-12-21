# NEMU

NEMU adalah platform Lost & Found untuk mahasiswa UMM. Aplikasi Laravel ini menyediakan halaman pencarian barang dan fitur CRUD laporan barang dengan database SQLite.

## Persyaratan

- PHP 8.3 atau lebih baru
- Composer
- Ekstensi PHP SQLite (`pdo_sqlite` dan `sqlite3`)

## Menjalankan aplikasi

Dari direktori root project, jalankan:

```sh
composer install
test -f .env || cp .env.example .env
touch database/database.sqlite
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan serve
```

Pastikan koneksi database di `.env` menggunakan:

```dotenv
DB_CONNECTION=sqlite
```

Buka `http://127.0.0.1:8000`.

- `/` — halaman utama NEMU dengan ringkasan, pencarian, filter, dan laporan terbaru.
- `/lapor-hilang` — formulir laporan barang hilang.
- `/lapor-temuan` — formulir laporan barang ditemukan.
- `/laporan` — daftar laporan, pencarian/filter, dan CRUD yang terhubung ke REST API.
- `/register` — membuat akun NEMU lokal dengan NIM dan password.
- `/login` — masuk menggunakan akun NEMU yang sudah terdaftar.

Data laporan lama tidak disertakan di Git karena berisi informasi kontak pelapor. Untuk memindahkan salinan lokal `legacy/db.json` ke SQLite, jalankan `php artisan db:seed --class=LegacyBarangSeeder`. Importer mempertahankan ID sumber dan aman dijalankan ulang.

Akun lokal menyimpan password dalam bentuk hash Laravel. Pendaftaran tidak memverifikasi NIM ke sistem UMM. Pengunjung dapat melihat halaman utama dan mencari laporan; pengguna yang masuk dapat membuat, mengubah, dan menghapus laporan.

## SEO teknis

Atur `APP_URL` ke origin kanonis situs saat deploy (gunakan URL HTTPS). `/robots.txt` dan `/sitemap.xml` mengambil origin dari konfigurasi ini; sitemap saat ini hanya mencantumkan halaman utama. Di environment production, HTTPS dipaksakan secara default dan dapat dioverride dengan `FORCE_HTTPS`. URL lama `/nemu` diarahkan permanen ke `/`.

## API & JWT (Week 11–12)

Autentikasi API memakai JWT (`php-open-source-saver/jwt-auth`), terpisah dari login web yang tetap memakai session. Siapkan secret sekali:

```sh
php artisan jwt:secret
```

| Method | Endpoint | Akses | Keterangan |
| --- | --- | --- | --- |
| POST | `/api/login` | publik | body `nim` + `password`, mengembalikan `access_token` |
| GET | `/api/me` | token | data pengguna dari token |
| POST | `/api/refresh` | token | menukar token dengan yang baru |
| POST | `/api/logout` | token | token dimasukkan ke blacklist |
| GET | `/api/items` | token | daftar laporan, filter `q`, `status`, `kategori` |
| GET | `/api/items/{id}` | token | detail laporan |
| POST | `/api/items` | token | buat laporan (JSON atau `multipart/form-data` dengan field `foto`) |
| PUT | `/api/items/{id}` | token | ubah laporan; untuk upload foto kirim `POST` + field `_method=PUT` |
| DELETE | `/api/items/{id}` | token | hapus laporan beserta file fotonya |

Kirim token pada header `Authorization: Bearer <token>`. Tanpa token atau dengan token tidak valid, API menjawab `401` berbentuk JSON.

Upload foto (Week 12): file divalidasi (`image`, `mimes:jpeg,png,webp`, maks. 5 MB), disimpan di disk `public` pada folder `barang/`, dan hanya path-nya yang disimpan di kolom `foto`. Jalankan `php artisan storage:link` agar file bisa diakses dari browser.

## Integrasi API (Week 13)

Week 13 terintegrasi pada alur yang sudah ada, bukan halaman terpisah. Form login meminta JWT melalui `POST /api/login`, lalu halaman `/laporan` memakai Bearer token untuk GET/filter daftar laporan, delete, serta form `/laporan/create` dan `/laporan/{id}/edit` untuk create, update, dan upload foto lewat `FormData`. Token disimpan di `sessionStorage` tab browser.

API di origin Laravel yang sama tidak memerlukan CORS. Untuk frontend terpisah saat development, CORS mengizinkan `http://localhost:3000` dan `http://127.0.0.1:3000` secara default. Ubah `CORS_ALLOWED_ORIGINS` di `.env` menjadi daftar origin frontend yang dipercaya, pisahkan dengan koma. Endpoint menggunakan Bearer token, bukan cookie, sehingga CORS tidak mengizinkan credentials.

## Struktur data

Model `App\Models\Barang` menyimpan nama, kategori, lokasi, tanggal, jam, deskripsi, status, identitas kontak pelapor, foto, dan lokasi penyimpanan. Migration tabel `barangs` dijalankan dengan:

```sh
php artisan migrate
```

Foto baru disimpan pada disk publik Laravel. Setelah menjalankan `php artisan storage:link`, file dapat ditampilkan melalui halaman NEMU.

## Test

```sh
php artisan test
```

Test mencakup operasi Eloquent `create`, `all`, dan `find`, filter laporan, formulir laporan hilang/temuan, validasi, serta siklus tambah-edit-hapus.

## Kode NEMU versi sebelumnya

Kode PHP dan JSON Server sebelumnya tetap disimpan di `legacy/` sebagai arsip. Aplikasi aktif di root project menggunakan Laravel.

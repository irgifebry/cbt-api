# CBT API

Layanan REST API Computer Based Test (CBT) mandiri untuk U-Cademy berbasis Laravel 13 dan PHP 8.3. Repositori ini terisolasi dari LMS dan menggunakan basis data SQLite lokal secara default.

## Kebutuhan Sistem

- Docker Desktop terpasang dan dalam kondisi aktif.
- Docker image `ucademy-php83-composer` (PHP 8.3 CLI, Composer 2, dan ekstensi zip).

Untuk membangun image secara lokal dari `Dockerfile` yang disediakan:

```sh
docker build -t ucademy-php83-composer .
```

Seluruh perintah PHP, Composer, Artisan, dan pengujian dijalankan di dalam container Docker tersebut; tidak memerlukan instalasi PHP atau Composer di mesin lokal/host. Jalankan perintah dari root repositori ini.

## Setup Lokal

```sh
cp .env.example .env
touch database/database.sqlite
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer composer install
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan key:generate
```

Berkas `.env` dan basis data SQLite merupakan berkas runtime lokal dan diabaikan oleh Git.

## Migrasi Basis Data

Menjalankan migrasi ke basis data SQLite lokal:

```sh
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan migrate
```

Migrasi `2026_11_28_000001_create_cbt_schema_skeleton.php` membuat 10 tabel ERD sebagai **schema skeleton**: kolom yang terkait Q01–Q12 sengaja `nullable` dan tanpa nilai bawaan, sehingga struktur tidak mengunci keputusan dosen. Data contoh dapat diisi/diisi ulang dengan:

```sh
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan db:seed --class=CbtSampleDataSeeder
```

Koneksi basis data default adalah SQLite dengan berkas `database/database.sqlite`. Pengaturan dapat disesuaikan melalui berkas `.env`; jangan tambahkan kredensial basis data LMS ke layanan ini.

## Menjalankan Server Lokal

Aplikasi ini tidak menyediakan halaman antarmuka web (HTML). Jalankan server lokal untuk melayani permintaan REST API:

```sh
docker run --rm -p 8000:8000 -v "$PWD:/app" -w /app ucademy-php83-composer php artisan serve --host=0.0.0.0
```

Pastikan Docker Desktop tetap aktif selama server berjalan. Health check bawaan Laravel tersedia pada rute `/up`.

## Dokumentasi API & Desain Basis Data

- [Spesifikasi OpenAPI](docs/openapi.yaml) — Kontrak resmi endpoint yang telah diimplementasikan.
- [Koleksi Postman](docs/postman/CBT-API.postman_collection.json) — Berkas koleksi untuk pengujian endpoint di Postman.
- [Diagram ERD Konseptual](docs/erd-konseptual.md) — Pemodelan relasi entitas basis data (PRD Bab 9).

Koleksi Postman memiliki variabel `baseUrl` dengan nilai default `http://localhost:8000`. Sesuaikan di Postman jika server lokal menggunakan port lain.

### Standar Format Response API (PRD Bab 8)

Seluruh endpoint API menggunakan format JSON terstandarisasi:

- **Format Sukses:**
  ```json
  {
    "success": true,
    "message": "Pesan deskriptif keberhasilan",
    "data": { ... }
  }
  ```

- **Format Gagal / Error:**
  ```json
  {
    "success": false,
    "message": "Pesan deskriptif kesalahan",
    "errors": { ... }
  }
  ```

### Endpoint Tersedia

- **Rute:** `GET /api/health`
- **Fungsi:** Pemeriksaan ketersediaan layanan API CBT mandiri.
- **Response:** HTTP 200 OK
  ```json
  {"success":true,"service":"cbt-api"}
  ```
- **Keamanan & Privasi:** Hanya memeriksa ketersediaan service; tidak mengekspos kredensial, konfigurasi environment, data debug, maupun data pengguna.

## Pengujian Otomatis

Jalankan skrip verifikasi lokal dari direktori kerja mana pun:

```sh
./scripts/verify-local.sh
```

Skrip tersebut akan membangun Docker image, menjalankan migrasi pada basis data SQLite in-memory yang terisolasi, mengeksekusi seluruh pengujian unit/feature, dan memverifikasi bahwa hanya rute `/api/health` dan `/up` yang terdaftar. Skrip tidak akan menyentuh atau memodifikasi berkas database pengembangan lokal `database/database.sqlite`.

Jalankan test suite langsung dari root repositori:

```sh
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan test
```

Jalankan pengujian tertentu:

```sh
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan test --filter=ApiResponseFormatTest
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan test --filter=HealthEndpointTest
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan test --filter=ApiDocumentationContractTest
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan test --filter=CbtSchemaSkeletonTest
```

## Batasan Cakupan Saat Ini

Repositori ini memuat fondasi REST API mandiri, kontrak dokumentasi health check, standar error handling, dan schema skeleton 10 tabel ERD beserta data contoh. Belum ada fitur autentikasi/login maupun endpoint bisnis ujian CBT; tabel-tabel belum dipakai oleh rute mana pun. Belum siap digunakan untuk lingkungan produksi publik.

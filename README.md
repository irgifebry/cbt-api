# CBT API

Layanan REST API **CBT internal pengganti layanan/API CBT eksternal** U-Cademy berbasis Laravel 13 dan PHP 8.3. Repositori ini terisolasi dari LMS dan menggunakan basis data SQLite lokal secara default.

> **Status arah — 4 Desember 2026** (sumber: Irgi Febryansyah): mesin ini bersifat **fully internal** (tanpa panggilan ke API CBT eksternal), difokuskan pada CBT — bukan platform kursus lengkap — dan **dibangun serta diuji terpisah** bersama [`cbt-frontend`](https://github.com/irgifebry/cbt-frontend). Fase ini **tidak mengubah** `lms-backend`, `lms-frontend`, atau `lms-mobile`; jalur lama `link_cbt` / `token_cbt` / `nilai_cbt` tetap utuh sebagai **acuan migrasi**. `cbt-api` adalah satu-satunya sumber identitas pada fase pengujian (akun internal, token `cbt_token`); mode `lms` (`user_token`/`user_role`) disiapkan hanya sebagai *seam* migrasi, belum diaktifkan. **Q01–Q11 tetap terbuka** dan usulannya bersifat provisional, bukan keputusan Pak Fitrah. **Q12 kini pertanyaan migrasi**, bukan penghalang fase pengujian. Pak Fitrah tetap dosen pembimbing.

**Desain dan arahan lengkap:** [PRD CBT internal](https://github.com/irgifebry/cbt-frontend/blob/main/CBT-API.md) · [matriks kebutuhan](https://github.com/irgifebry/cbt-frontend/blob/main/docs/cbt-requirements-matrix.md) · [dokumen cakupan seluruh CBT](https://github.com/irgifebry/cbt-frontend/blob/main/docs/cakupan-seluruh-cbt.md) · [peta integrasi — referensi migrasi aktif](https://github.com/irgifebry/cbt-frontend/blob/main/docs/peta-integrasi-lms-cbt.md) · [kontrak migrasi LMS](https://github.com/irgifebry/cbt-frontend/blob/main/docs/kontrak-migrasi-lms.md) · [lembar konsultasi satu halaman](https://github.com/irgifebry/cbt-frontend/blob/main/docs/lembar-konsultasi-cbt.md). Tautan ini mengarah ke repositori `cbt-frontend` yang terpisah.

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

Migrasi `2026_11_28_000001_create_cbt_schema_skeleton.php` membuat 10 tabel ERD sebagai **schema skeleton**: kolom yang terkait keputusan yang masih terbuka (Q01–Q11; Q12 kini pertanyaan migrasi) sengaja `nullable` dan tanpa nilai bawaan, sehingga struktur tidak mengunci keputusan dosen. Migrasi lanjutan `2026_12_04_000000` mengubah `users.id` dan `personal_access_tokens.tokenable_id` menjadi **UUID** (bukan integer); `000003`–`000004` menambah `courses` dan `course_participants`; `000005` menambah `external_references` sebagai *seam* migrasi. Seluruh identitas yang dipakai adalah UUID internal, bukan ID legasi.

> **Penting:** konversi `2026_12_04_000000` membangun ulang tabel `users`, `sessions`, dan `personal_access_tokens` tanpa memindahkan data. Jika basis data SQLite lokal sudah berisi akun dengan ID integer, hapus `database/database.sqlite` atau jalankan `php artisan migrate:fresh` terlebih dahulu sebelum menerapkan migrasi tersebut.

Data contoh dapat diisi/diisi ulang (aman dijalankan dua kali) dengan:

```sh
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan db:seed --class=CbtSampleDataSeeder
```

### Akun dan data demo internal

Seeder `CbtSampleDataSeeder` membuat akun sungguhan di `cbt-api`, bukan ID sampel maupun akun LMS. Kata sandi kedua akun demo adalah **`rahasia123`** (tersimpan ter-hash); gunakan `POST /api/login` dengan email yang tercantum di bawah.

| Entitas | UUID tetap | Email demo |
|---|---|---|
| Instruktur | `11111111-1111-4111-8111-111111111111` | `instruktur@cbt-demo.test` |
| Peserta | `22222222-2222-4222-8222-222222222222` | `peserta@cbt-demo.test` |
| Kursus | `33333333-3333-4333-8333-333333333333` | — |
| Assessment | `44444444-4444-4444-8444-444444444444` | — |
| Attempt | `55555555-5555-4555-8555-555555555555` | — |
| Peserta kursus | `66666666-6666-4666-8666-666666666666` | — |

Seeder juga mengisi 10 soal empat tipe (pilihan tunggal, beberapa jawaban benar, esai, unggah dokumen) dengan opsi dan kunci, 10 hubungan soal–ujian berbobot **10 setiap soal (total 100)**, dan satu attempt. Baris jawaban, berkas, nilai, hasil, dan event proctor hanya **placeholder struktural** — kolom payload Q01–Q11 (isi jawaban, nilai, status, waktu, dan metadata proctor) sengaja `null`, bukan jawaban atau hasil yang sudah terisi.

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
- [Diagram ERD Konseptual](docs/erd-konseptual.md) — Pemodelan relasi entitas basis data (PRD Bab 9), tabel identitas internal (`users.id` UUID, `users.role`, `personal_access_tokens.tokenable_id` UUID), kursus internal (`courses`, `course_participants`), dan *seam* migrasi (`external_references`).
- [Rancangan Kontrak API CBT](docs/rancangan-kontrak-api-cbt.md) — Draft Fase 1: inventaris endpoint, aturan peran/kepemilikan, dan bagian yang menunggu Q01–Q12; belum diimplementasikan.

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

### Autentikasi internal (fase pengujian)

Autentikasi internal tersedia untuk pengujian; endpoint bisnis masih menunggu Q01–Q11. Token Sanctum dikirim sebagai `Authorization: Bearer <token>`. Registrasi publik hanya membuat `peserta`; nilai `role` yang dikirim klien diabaikan. Akun `instruktur` dibuat secara internal/seed. Middleware `role` (`App\Http\Middleware\EnsureRole`) tersedia untuk membatasi rute berdasarkan peran internal, contoh `['auth:sanctum', 'role:instruktur']`; pemetaan peran LMS tetap berada di seam migrasi.

| Endpoint | Auth | Fungsi |
|---|---|---|
| `POST /api/register` | publik | Membuat akun `peserta` + token (`201`). |
| `POST /api/login` | publik | Memverifikasi kredensial + token baru (`200`); salah kredensial `422`. |
| `GET /api/me` | Bearer token | Profil pengguna pemegang token (`200`); tanpa token `401`. |
| `POST /api/logout` | Bearer token | Mencabut token yang sedang dipakai (`200`). |

Contoh registrasi (perhatikan `role: "instruktur"` diabaikan):

```sh
curl -X POST http://localhost:8000/api/register \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"name":"Peserta Baru","email":"peserta-baru@example.test","password":"rahasia123","password_confirmation":"rahasia123","role":"instruktur"}'
```

```json
{
  "success": true,
  "message": "Registrasi berhasil",
  "data": {
    "user": {"id": "9d1c5e2a-3b4f-4c6d-8e5a-7f0b2c9d1e34", "name": "Peserta Baru", "email": "peserta-baru@example.test", "email_verified_at": null, "role": "peserta", "created_at": "...", "updated_at": "..."},
    "token": "1|exampleCbtWebToken"
  }
}
```

Contoh login, profil, dan logout:

```sh
curl -X POST http://localhost:8000/api/login -H 'Content-Type: application/json' \
  -d '{"email":"peserta-baru@example.test","password":"rahasia123"}'
curl http://localhost:8000/api/me -H 'Accept: application/json' -H 'Authorization: Bearer <token>'
curl -X POST http://localhost:8000/api/logout -H 'Accept: application/json' -H 'Authorization: Bearer <token>'
```

Respons login memakai format yang sama dengan registrasi (`message: "Login berhasil"`). `GET /api/me` mengembalikan `{"success":true,"message":"Data profil berhasil diambil","data":{...user...}}`; logout mengembalikan `{"success":true,"message":"Logout berhasil","data":null}`. Kredensial salah menghasilkan `{"success":false,"message":"Email atau kata sandi tidak valid.","errors":null}` dengan HTTP 422; tanpa token, `{"success":false,"message":"Autentikasi diperlukan.","errors":null}` dengan HTTP 401.

> **Pemetaan peran untuk migrasi (Q12, bukan keputusan dosen, belum aktif):** `instruktur` → `Dosen`, `peserta` → `Mahasiswa`. Mode `lms` (`user_token`/`user_role`) tetap *seam* migrasi; tidak ada koneksi ke LMS pada fase ini.

## Pengujian Otomatis

Jalankan skrip verifikasi lokal dari direktori kerja mana pun:

```sh
./scripts/verify-local.sh
```

Skrip tersebut akan membangun Docker image, menjalankan migrasi pada basis data SQLite in-memory yang terisolasi, mengeksekusi seluruh pengujian unit/feature, dan memverifikasi bahwa rute yang terdaftar hanya `/api/health`, `/api/register`, `/api/login`, `/api/logout`, `/api/me`, dan `/up` (tanpa rute LMS maupun `sanctum/csrf-cookie`). Skrip tidak akan menyentuh atau memodifikasi berkas database pengembangan lokal `database/database.sqlite`.

Jalankan test suite langsung dari root repositori:

```sh
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan test
```

Jalankan pengujian tertentu:

```sh
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan test --filter=ApiResponseFormatTest
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan test --filter=HealthEndpointTest
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan test --filter=AuthTest
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan test --filter=ApiDocumentationContractTest
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan test --filter=CbtSchemaSkeletonTest
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan test --filter=CbtIndependentSeederTest
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan test --filter=CourseStructureTest
```

### Verifikasi akhir terhadap identitas LMS

Gate berikut memeriksa bahwa tidak ada identitas era LMS yang dipakai sebagai data aktif:

```sh
grep -R 'sample-\|link_cbt\|token_cbt\|nilai_cbt' database tests docs README.md | head
```

Kecocokan yang **diizinkan** (bukan pemakaian aktif): (1) paragraf status di README yang menyebut alur lama LMS hanya sebagai *acuan migrasi*; (2) predikat pembersih `where('id', 'like', 'sample-%')` dan assertion negatif di seeder/test untuk membuang/membuktikan tidak ada baris legasi; (3) kata "prefiks sample-" pada komentar; (4) baris perintah dan catatan ini sendiri. Kecocokan (1)–(3) sudah ada sebelum Task 3 dan tidak boleh dihapus tanpa mengubah konvensi dokumentasi repo. Pemeriksaan yang lebih ketat — tidak ada ID legasi pada baris yang di-seed, tidak ada rute LMS, dan tidak ada kolom keputusan yang terisi — dijamin oleh `CbtIndependentSeederTest`, `CbtSchemaSkeletonTest`, dan `./scripts/verify-local.sh`.

## Batasan Cakupan Saat Ini

Repositori ini memuat fondasi REST API **CBT internal pengganti layanan eksternal**: kontrak dokumentasi health check, standar error handling, autentikasi internal berbasis token (`cbt_token`) untuk pengujian, schema skeleton 10 tabel ERD, tabel identitas ber-UUID, `courses`/`course_participants`, *seam* `external_references`, dan data contoh berupa akun/kursus/ujian internal. Kolom yang terkait Q01–Q11 sengaja `nullable` tanpa nilai bawaan agar tidak mengunci keputusan yang belum diambil. **Autentikasi internal tersedia untuk pengujian; middleware otorisasi peran `role` sudah tersedia; endpoint bisnis masih menunggu Q01–Q11** dan tabel-tabel CBT belum dipakai rute mana pun. Tidak ada panggilan ke API CBT eksternal, tidak ada koneksi ke LMS pada fase ini, dan belum siap untuk produksi. Untuk arah/desain rujuk tautan di bagian atas; untuk pemindahan ke LMS kelak rujuk [peta integrasi — referensi migrasi aktif](https://github.com/irgifebry/cbt-frontend/blob/main/docs/peta-integrasi-lms-cbt.md).

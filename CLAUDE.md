# CLAUDE.md

Panduan untuk Claude Code saat bekerja di repositori `cbt-api` (backend CBT mandiri U-Cademy).

## Konteks singkat

- Laravel 13 / PHP 8.3, berjalan lewat Docker image `ucademy-php83-composer`, SQLite lokal.
- Status saat ini: **fondasi + autentikasi internal + kursus internal**. Endpoint: `GET /api/health`, `POST /api/register`, `POST /api/login`, `POST /api/logout`, `GET /api/me`; format response seragam lewat `app/Traits/ApiResponse.php` dan handler global di `bootstrap/app.php`.
- `docs/erd-konseptual.md` berisi 10 entitas CBT dengan **schema skeleton** fisik (`2026_11_28_000001_create_cbt_schema_skeleton.php`) + seeder, §5 tabel identitas/kursus internal (`users.id` UUID, `users.role`, `personal_access_tokens.tokenable_id` UUID, `courses`, `course_participants`), dan §6 `external_references` sebagai *seam* migrasi. Migrasi lanjutan `2026_12_04_000000`–`000005` mengubah identitas ke UUID dan menambah kursus. `docs/openapi.yaml` dan `docs/postman/` mencakup health dan empat endpoint autentikasi.
- Seeder `CbtSampleDataSeeder` idempoten dan memakai identitas internal ber-UUID tetap (instruktur `11111111-...`, peserta `22222222-...`, kursus `33333333-...`, kata sandi demo `rahasia123`); 10 soal empat tipe dengan bobot 10 per soal (total 100). Tidak ada ID `sample-*` pada data yang di-seed.
- Autentikasi internal (`cbt_token` memakai token Sanctum) tersedia untuk pengujian: registrasi publik selalu `peserta`, input `role` diabaikan; `instruktur` dibuat internal/seed. Middleware `role` (`EnsureRole`) tersedia untuk peran internal. Belum ada endpoint bisnis; aturan produk Q01–Q11 belum diputuskan. Draft kontrak teknis ada di `docs/rancangan-kontrak-api-cbt.md`. Tabel CBT belum dipakai rute mana pun; mode `lms` belum aktif.
- **Arah produk terbaru (22 Desember 2026):** platform kursus online mandiri, tidak terikat kampus. Ruangguru adalah acuan kategori, bukan spesifikasi fitur. Gunakan konsep guru/pengajar dan siswa/peserta kursus. CBT adalah bagian penilaian platform; fitur kursus lain belum dirinci. CBT yang sudah dibangun tetap berada di `cbt-api` + `cbt-frontend` untuk pengujian internal.
- Q01–Q11 adalah aturan produk yang terbuka untuk diputuskan pemilik produk, bukan pertanyaan menunggu dosen. Catatan yang menyebut Pak Fitrah dan Q12/migrasi LMS adalah konteks lama; jangan jadikan keputusan atau target aktif. Jangan mengubah LMS kecuali diminta eksplisit.
- Posisikan repo ini sebagai proyek internal U-Cademy dalam dokumentasi dan metadata publik: jangan bawa konteks akademik personal penulis ke teks, nama file, atau metadata repo.
- Frontend demo ada di repo terpisah `cbt-frontend/`; jangan digabungkan ke sini.

## Aturan kerja

1. Setiap perubahan harus disertai dokumentasi yang sama: OpenAPI, contoh request/response, ERD/README, dan langkah verifikasi (CBT-R12). Untuk melihat daftar aturan produk yang masih terbuka, gunakan `../docs/lembar-konsultasi-cbt.md`; daftar itu bukan konsultasi dosen atau spesifikasi yang sudah disetujui.
2. Migration skeleton dengan kolom `nullable` tanpa default/constraint diizinkan; yang dilarang adalah mengunci Q01–Q12 lewat nilai bawaan, constraint, atau endpoint.
3. Jangan mengubah `lms-backend/`, `lms-frontend/`, `lms-mobile/`, atau alur `link_cbt`/`token_cbt`/`nilai_cbt` dari repo ini.
4. Verifikasi memakai `./scripts/verify-local.sh` (Docker, SQLite in-memory). Tidak ada GitHub Actions: workflow dihapus 28 Nov 2026 karena akun GitHub terkunci akibat billing; verifikasi lokal satu-satunya gate.
5. Untuk cakupan menyeluruh, baca `../cbt-frontend/docs/cakupan-seluruh-cbt.md` atau PRD `../CBT-API.md` bersama arah produk terbaru di root `AGENTS.md`. `../docs/peta-integrasi-lms-cbt.md` dan `../docs/kontrak-migrasi-lms.md` adalah proposal historis; jangan gunakan sebagai rencana aktif tanpa permintaan integrasi yang eksplisit.

## Perintah

```bash
cp .env.example .env
touch database/database.sqlite
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer composer install
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan key:generate
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan migrate
docker run --rm -p 8000:8000 -v "$PWD:/app" -w /app ucademy-php83-composer php artisan serve --host=0.0.0.0
docker run --rm -v "$PWD:/app" -w /app ucademy-php83-composer php artisan test
./scripts/verify-local.sh
```

## Kewajiban pembaruan menyeluruh

Setiap perubahan pada CBT — kode, dokumentasi, atau konfigurasi — wajib diikuti pembaruan yang sesuai agar tidak ada yang tertinggal:

1. **Dokumentasi:** README, `docs/cakupan-seluruh-cbt.md`, `docs/cbt-ui-catatan.md`, OpenAPI/ERD bila kontrak atau skema berubah, contoh request/response, dan langkah verifikasi (CBT-R12).
2. **Diagram:** bila cakupan, arsitektur, atau status keputusan berubah, perbarui diagram cakupan memakai skill `diagram-design`. Diagram cakupan tersedia di `docs/diagram-cakupan.html`, dengan `diagram-cakupan.png` dan `diagram-cakupan.svg` di folder yang sama; perbarui bila cakupan atau arsitektur berubah.
3. **Repository:** jaga metadata GitHub (deskripsi About, homepage, topics), status branch, dan sinkronisasi remote agar tetap rapi.
4. **Memori AI:** perbarui `AGENTS.md` dan `CLAUDE.md` (root serta repo terkait) bila aturan, status, atau keputusan berubah, supaya agen baru otomatis mengikuti keadaan terbaru.
5. **Screenshot UI:** setiap perubahan tampilan wajib diambil screenshot terbaru (memakai `agent-browser` atau Orca), disimpan di `cbt-frontend/docs/screenshots/`, lalu diperbarui pada lampiran `docs/cbt-ui-catatan.md`. Jangan membiarkan screenshot lama menggambarkan UI yang sudah berubah.

Jangan menganggap pekerjaan selesai sebelum kelima hal di atas dicek.

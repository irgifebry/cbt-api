# Rancangan Kontrak API CBT

**Status:** draft teknis untuk Fase 1. Bukan keputusan Pak Fitrah dan bukan janji implementasi. Q01–Q11 masih terbuka; bagian yang bergantung pada jawaban ditandai dan tidak boleh diimplementasikan lebih dulu. Sumber pemetaan migrasi: [kontrak migrasi LMS](https://github.com/irgifebry/cbt-frontend/blob/main/docs/kontrak-migrasi-lms.md) dan [peta integrasi](https://github.com/irgifebry/cbt-frontend/blob/main/docs/peta-integrasi-lms-cbt.md).

Dokumen ini menjawab: *"Endpoint apa yang akan dibangun, siapa yang boleh memanggilnya, data milik siapa yang boleh dibaca/diubah, dan bagian mana yang menunggu keputusan?"*

## 1. Konvensi

- Base path `/api`; autentikasi fase pengujian memakai Bearer token Sanctum (`cbt_token`).
- Semua respons memakai `app/Traits/ApiResponse.php`:
  - Sukses: `{success: true, message, data}`
  - Gagal: `{success: false, message, errors}`
- Peran internal: `instruktur` dan `peserta`. Middleware `role` (`app/Http/Middleware/EnsureRole.php`) membatasi rute.
- Setiap rute wajib memeriksa **peran dan kepemilikan**:
  - instruktur hanya mengakses ujian/kursus miliknya;
  - peserta hanya mengakses attempt miliknya.
- Token tidak boleh berada di query string atau log. Peluncuran dari LMS memakai URL bertanda tangan dan berkedaluwarsa.
- Waktu ujian dihitung server, bukan jam browser.
- Endpoint yang mengubah data tidak dianggap aman untuk deployment publik sampai autentikasi produksi disetujui.

## 2. Inventaris Endpoint

Status `ada` hanya untuk endpoint autentikasi/health yang sudah berjalan. Sisanya `draft` dan menunggu keputusan terkait.

### 2.1 Dasar (sudah ada)

| Method | Path | Peran | Kepemilikan | Q terkait | Status |
|---|---|---|---|---|---|
| GET | `/health` | publik | — | — | ada |
| POST | `/register` | publik | — | — | ada |
| POST | `/login` | publik | — | — | ada |
| POST | `/logout` | semua terautentikasi | token sendiri | — | ada |
| GET | `/me` | semua terautentikasi | diri sendiri | Q12 | ada |

### 2.2 Pengelolaan ujian (instruktur)

| Method | Path | Peran | Kepemilikan | Q terkait | Status |
|---|---|---|---|---|---|
| GET | `/assessments` | instruktur | kursus miliknya | Q12 | draft |
| POST | `/assessments` | instruktur | kursus miliknya | Q12 | draft |
| GET | `/assessments/{id}` | instruktur | ujian miliknya | Q07 | draft |
| PATCH | `/assessments/{id}` | instruktur | ujian miliknya | Q02, Q07 | draft |
| POST | `/assessments/{id}/publish` | instruktur | ujian miliknya | Q07, Q10 | draft |
| GET | `/assessments/{id}/questions` | instruktur | ujian miliknya | Q11 | draft |
| POST | `/assessments/{id}/questions` | instruktur | ujian miliknya | Q01, Q02, Q06 | draft |
| GET | `/assessments/{id}/results` | instruktur | ujian miliknya | Q04 | draft |

Aturan minimum:
- Total bobot soal tidak boleh melebihi 100 (CBT-R05). Perlakuan di bawah 100 menunggu Q02.
- Soal yang sudah diterbitkan tidak boleh diubah; cara koreksi menunggu Q07.
- Jangan menormalkan bobot atau menambah aturan attempt atas inisiatif sendiri.

### 2.3 Pengerjaan ujian (peserta)

| Method | Path | Peran | Kepemilikan | Q terkait | Status |
|---|---|---|---|---|---|
| GET | `/assessments/available` | peserta | kursus tempat ia terdaftar | Q05, Q12 | draft |
| POST | `/attempts` | peserta | assessment yang tersedia | Q03, Q10, Q11 | draft |
| GET | `/attempts/{id}` | peserta | attempt miliknya | Q10, Q11 | draft |
| PATCH | `/attempts/{id}/answers/{questionId}` | peserta | attempt miliknya | Q01, Q06, Q10 | draft |
| POST | `/attempts/{id}/submit` | peserta | attempt miliknya | Q01, Q02, Q10 | draft |
| GET | `/attempts/{id}/result` | peserta | attempt miliknya | Q04 | draft |
| POST | `/proctor-events` | peserta | attempt miliknya | Q08, Q09 | draft |

Aturan minimum:
- Autosave harus idempotent dan boleh diulang setelah koneksi pulih (CBT-R08).
- Jawaban setelah submit atau setelah batas waktu ditolak.
- Kunci jawaban tidak boleh ikut terkirim sebelum Q04 diputuskan.
- Event proctoring hanya dicatat; jangan menambah peringatan, penghentian, atau penalti sebelum Q08/Q09 diputuskan.

### 2.4 Seam migrasi

| Kebutuhan | Lokasi | Q terkait | Status |
|---|---|---|---|
| Terjemahan `id_tugas`/`id_peserta` ke ID internal | tabel `external_references` | Q12 | draft |
| Terjemahan peran `Dosen`/`Mahasiswa` | guard peran mode `lms` | Q12 | belum aktif |
| Launch bertanda tangan dari LMS | `lms-backend` | Q12 | belum ada |
| Sinkronisasi nilai final ke `nilai_cbt` | `lms-backend` | Q04, Q12 | belum ada |

## 3. Ketergantungan Keputusan

| Q | Bagian kontrak yang menunggu |
|---|---|
| Q01 | penilaian pilihan ganda banyak jawaban; isi nilai per soal |
| Q02 | nilai akhir bila bobot < 100 |
| Q03 | validasi jumlah attempt |
| Q04 | field hasil, umpan balik, kunci jawaban yang boleh tampil |
| Q05 | platform peserta (web/mobile) memengaruhi entry, bukan bentuk API |
| Q06 | validasi format/ukuran/jumlah unggahan |
| Q07 | publish ulang, tarik, batalkan, atau versi baru |
| Q08 | jenis event proctoring yang disimpan |
| Q09 | konsekuensi event keluar layar penuh |
| Q10 | mulai timer, auto-submit, expiry, dan resume |
| Q11 | pengacakan opsi dan penyimpanan urutan per attempt |
| Q12 | referensi kursus, identitas, dan validasi token LMS |

## 4. Aturan Sebelum Endpoint Dibuat

1. Tulis path, skema request/response, dan kode error di `docs/openapi.yaml`.
2. Tulis test otorisasi lebih dulu: tanpa token 401, peran salah 403, pemilik benar 200, non-pemilik 403/404.
3. Implementasikan memakai Form Request, `ApiResponse`, throttle, dan UUID.
4. Jangan mengisi kolom Q-dependent dengan nilai bawaan yang mengunci keputusan.
5. Setelah lulus, perbarui dokumentasi dan contoh Postman pada perubahan yang sama.

## 5. Yang Sengaja Belum Ditentukan

- Skor parsial atau exact match.
- Normalisasi bobot.
- Jumlah attempt.
- Kapan hasil dan kunci jawaban terlihat.
- Format unggahan.
- Mekanisme koreksi soal terbit.
- Event dan konsekuensi proctoring.
- Aturan timer dan pengacakan.
- Pemetaan ID dan token LMS.

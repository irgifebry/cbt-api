# Entity Relationship Diagram (ERD) Konseptual — CBT API

Dokumen ini mendokumentasikan pemodelan data konseptual untuk REST API Computer Based Test (CBT) mandiri U-Cademy, mengacu pada **PRD Bab 9**.

> **Status Skema:** Konseptual dan fisik (*schema skeleton*). Sepuluh entitas CBT dibuat oleh `database/migrations/2026_11_28_000001_create_cbt_schema_skeleton.php`; tabel identitas/kursus internal menyusul lewat migrasi `2026_12_04_000000`–`000005` (UUID `users.id`, `personal_access_tokens`, `courses`, `course_participants`, `external_references`). Kolom yang berkaitan dengan Q01–Q11 sengaja `nullable` dan tanpa nilai bawaan: skema menyimpan struktur, **bukan keputusan dosen**. Lihat §4 dan §5.

---

## 1. Diagram Relasi Entitas (Mermaid)

```mermaid
erDiagram
    USERS ||--o{ COURSES : "mengajar (instruktur)"
    COURSES ||--o{ COURSE_PARTICIPANTS : "mendaftarkan peserta"
    USERS ||--o{ COURSE_PARTICIPANTS : "mengikuti kursus"
    COURSES ||--o{ ASSESSMENTS : "memiliki ujian internal"
    USERS ||--o{ EXAM_ATTEMPTS : "mengerjakan ujian"
    USERS ||--o{ QUESTION_GRADES : "menilai (instruktur)"

    ASSESSMENTS ||--o{ ASSESSMENT_QUESTIONS : "memiliki daftar soal"
    QUESTIONS ||--o{ ASSESSMENT_QUESTIONS : "digunakan pada"
    QUESTIONS ||--o{ QUESTION_OPTIONS : "memiliki opsi pilihan"
    
    ASSESSMENTS ||--o{ EXAM_ATTEMPTS : "memiliki sesi pengerjaan"
    EXAM_ATTEMPTS ||--o{ ATTEMPT_ANSWERS : "memiliki jawaban peserta"
    QUESTIONS ||--o{ ATTEMPT_ANSWERS : "dijawab pada"
    
    ATTEMPT_ANSWERS ||--o| ANSWER_FILES : "mengunggah berkas"
    ATTEMPT_ANSWERS ||--o| QUESTION_GRADES : "dinilai per soal"
    
    EXAM_ATTEMPTS ||--o| EXAM_RESULTS : "menghasilkan nilai akhir"
    EXAM_ATTEMPTS ||--o{ PROCTOR_EVENTS : "mencatat aktivitas browser"

    ASSESSMENTS {
        uuid id_assessment PK
        string title
        text description
        text instructions
        string course_id "referensi ke courses internal (UUID)"
        datetime start_time
        datetime end_time
        int duration_minutes
        int max_attempts
        decimal passing_grade
        string result_visibility
        enum status "draft, published, archived"
        timestamps created_at
    }

    QUESTIONS {
        uuid id_question PK
        enum question_type "single_choice, multiple_choice, essay, document_upload"
        text question_text
        text explanation
        timestamps created_at
    }

    QUESTION_OPTIONS {
        uuid id_option PK
        uuid id_question FK
        text option_text
        boolean is_correct "Hanya terlihat oleh instruktur"
        int order_number
    }

    ASSESSMENT_QUESTIONS {
        uuid id_assessment_question PK
        uuid id_assessment FK
        uuid id_question FK
        decimal weight "Bobot soal pada ujian ini"
        int order_number "Urutan default sebelum diacak"
    }

    EXAM_ATTEMPTS {
        uuid id_attempt PK
        uuid id_assessment FK
        string user_id "UUID pengguna cbt-api"
        int attempt_number
        datetime started_at
        datetime expires_at
        datetime submitted_at
        enum status "in_progress, submitted, expired, graded"
        json question_order "Urutan soal yang diacak untuk attempt ini"
    }

    ATTEMPT_ANSWERS {
        uuid id_answer PK
        uuid id_attempt FK
        uuid id_question FK
        text text_answer "Untuk esai atau opsi terpilih"
        json selected_options "Untuk single_choice atau multiple_choice"
        datetime answered_at
    }

    ANSWER_FILES {
        uuid id_file PK
        uuid id_answer FK
        string original_filename
        string storage_path "Disimpan privat non-publik"
        string file_mime
        int file_size_bytes
    }

    QUESTION_GRADES {
        uuid id_grade PK
        uuid id_answer FK
        decimal score "Skor yang diperoleh (<= bobot soal)"
        text feedback "Catatan dari instruktur"
        string graded_by "UUID instruktur cbt-api"
        datetime graded_at
    }

    EXAM_RESULTS {
        uuid id_result PK
        uuid id_attempt FK
        decimal final_score "Total akumulasi skor seluruh soal"
        boolean is_passed "Sesuai passing_grade ujian"
        enum grading_status "pending, partially_graded, fully_graded, finalized"
        datetime finalized_at
    }

    PROCTOR_EVENTS {
        uuid id_event PK
        uuid id_attempt FK
        enum event_type "tab_hidden, window_blur, window_focus, fullscreen_exit"
        datetime event_timestamp
        json metadata "Data pendukung dari browser"
    }

    USERS {
        uuid id PK "UUID sejak migrasi 2026_12_04_000000"
        string name
        string email UK
        string password "hash"
        string role "peserta (default) atau instruktur (internal/seed)"
    }

    COURSES {
        uuid id PK
        string judul
        text deskripsi "nullable"
        uuid instruktur_id FK "UUID users"
        timestamps created_at
    }

    COURSE_PARTICIPANTS {
        uuid id PK
        uuid course_id FK
        uuid user_id FK
        timestamps created_at "pasangan course_id + user_id unik"
    }

    EXTERNAL_REFERENCES {
        uuid id PK
        string entity_type
        uuid entity_id "tanpa FK lintas sistem"
        string external_system "default lms"
        string external_id "nullable: id_mk / id_jadwal / id_tugas"
        timestamps created_at "unik per entity_type + entity_id + external_system"
    }
```

---

## 2. Penjelasan Tanggung Jawab Entitas

| No | Entitas | Tanggung Jawab |
|---|---|---|
| 1 | `assessments` | Menyimpan konfigurasi umum ujian (judul, instruksi, durasi waktu, status publikasi). |
| 2 | `questions` | Bank soal mandiri yang memuat pertanyaan dari 4 tipe soal (pilihan ganda tunggal, pilihan ganda kompleks, esai, unggah dokumen). |
| 3 | `question_options` | Opsi pilihan jawaban untuk soal pilihan tunggal maupun ganda beserta penanda kunci jawaban. Kunci jawaban tidak pernah diekspos ke peserta. |
| 4 | `assessment_questions` | Tabel pivot relasi banyak-ke-banyak antara ujian dan soal, menyimpan bobot nilai per soal pada ujian terkait (maksimal total bobot 100). |
| 5 | `exam_attempts` | Mencatat sesi pengerjaan ujian peserta, waktu kedaluwarsa (timer server), urutan soal hasil pengacakan, dan status submit. |
| 6 | `attempt_answers` | Menyimpan jawaban peserta untuk setiap soal. Diperbarui secara otomatis (autosave) setiap kali peserta mengisi. |
| 7 | `answer_files` | Menyimpan metadata berkas yang diunggah peserta untuk tipe soal dokumen pada media penyimpanan privat. |
| 8 | `question_grades` | Hasil penilaian per soal (otomatis untuk PG, manual oleh instruktur untuk esai dan dokumen) serta catatan feedback. |
| 9 | `exam_results` | Rekapitulasi hasil ujian peserta, akumulasi nilai akhir, status kelulusan, dan status finalisasi nilai. |
| 10 | `proctor_events` | Log riwayat aktivitas browser peserta (pindah tab, keluar fullscreen, hilang fokus) untuk pengawasan instruktur. |
| 11 | `courses` | Kursus internal `cbt-api` (bukan kursus LMS); `instruktur_id` membatasi akses instruktur. Di luar 10 entitas Bab 9. |
| 12 | `course_participants` | Keanggotaan peserta pada kursus internal, dengan pasangan `(course_id, user_id)` unik. Di luar 10 entitas Bab 9. |
| 13 | `external_references` | *Seam* migrasi: padanan ID LMS untuk entitas internal; belum dipakai rute mana pun. Lihat §6. |

---

## 3. Aturan Desain Basis Data
1. **Pemisahan Basis Data:** Menggunakan basis data mandiri SQLite lokal (dapat dikonfigurasi ke RDBMS lain via `.env`), tidak terhubung langsung dengan basis data LMS U-Cademy.
2. **Kerahasiaan Kunci Jawaban:** Endpoint peserta tidak boleh menyertakan kolom `is_correct` dari `question_options`.
3. **Immutability Soal Terbit:** Sesuai keputusan konsultasi, soal yang telah dipublikasikan tidak boleh diubah untuk menjaga integritas penilaian.
4. **Keamanan Berkas Jawaban:** Berkas jawaban peserta (`answer_files`) wajib disimpan di storage privat yang membutuhkan otorisasi untuk diakses, bukan direktori publik.


---

## 4. Pemetaan ke skema fisik dan batas keputusan

Migration: `database/migrations/2026_11_28_000001_create_cbt_schema_skeleton.php` (10 entitas CBT), lalu `2026_12_04_000000` (konversi `users.id` dan `tokenable_id` ke UUID), `000001` (`personal_access_tokens`), `000002` (`users.role`), `000003` (`courses`), `000004` (`course_participants`), `000005` (`external_references`). Seeder data contoh: `database/seeders/CbtSampleDataSeeder.php` — 10 soal, bobot 10 per soal (total 100), akun/kursus/ujian/attempt ber-UUID tetap; diuji oleh `tests/Feature/CbtSchemaSkeletonTest.php` dan `tests/Feature/CbtIndependentSeederTest.php`.

| Tabel | Kolom sengaja netral | Terkait |
|---|---|---|
| `questions` | `question_type` hanya menyimpan salah satu dari empat tipe yang sudah diarahkan (R02) | R02 |
| `question_options` | `is_correct` adalah penanda kunci, bukan aturan nilai sebagian; `order_number` bukan hasil pengacakan | Q01, Q11 |
| `assessments` | `start_time`, `end_time`, `duration_minutes`, `max_attempts`, `passing_grade`, `result_visibility` | Q02, Q03, Q04, Q10 |
| `assessment_questions` | `weight` (nullable, tanpa batas bawah/atas selain aturan UI) | Q02 |
| `exam_attempts` | `attempt_number`, `started_at`, `expires_at`, `submitted_at`, `status`, `question_order` | Q03, Q10, Q11 |
| `attempt_answers` | `text_answer`, `selected_options`, `answered_at` | Q01, Q08 |
| `answer_files` | `file_mime`, `file_size_bytes` | Q06 |
| `question_grades` | `score`, `feedback`, `graded_by`, `graded_at` | Q01, Q02 |
| `exam_results` | `final_score`, `is_passed`, `grading_status`, `finalized_at` | Q02, Q04 |
| `proctor_events` | `event_type`, `event_timestamp`, `metadata` | Q08, Q09 |

Tidak ada `check` constraint, nilai bawaan numerik, atau validasi pada kolom tersebut. `assessments.status` hanya memiliki nilai awal `draft` sebagai keadaan awal siklus, bukan keputusan Q07. Seeder menetapkan `weight = 10` pada data contoh (total tepat 100, sesuai CBT-R05) tanpa mengubah sifat `nullable` kolomnya. Tidak ada endpoint bisnis yang memakai tabel-tabel ini sampai kontrak Bab 7 dan Q01–Q11 dikunci; Q12 adalah pertanyaan migrasi, bukan penghalang fase pengujian.

---

## 5. Tabel identitas dan kursus untuk pengujian internal (di luar 10 entitas CBT)

Tabel-tabel berikut bukan entitas CBT Bab 9 dan tidak termasuk 10 tabel schema skeleton di atas. Tabel `users` dan `personal_access_tokens` mendukung autentikasi internal `cbt-api`; `courses` dan `course_participants` menyediakan kursus internal; `external_references` menyiapkan *seam* migrasi. Mode `lms` tetap *seam* migrasi, belum diaktifkan.

| Tabel | Kolom relevan | Keterangan |
|---|---|---|
| `users` | `id` **UUID** (`2026_12_04_000000`, bukan integer), `name`, `email`, `password` (hashed), `role`, `email_verified_at`, `timestamps` | Akun internal. `role` bernilai `peserta` untuk registrasi publik; `instruktur` dibuat internal/seed. Nilai `role` tidak boleh diambil dari input registrasi. Seeder membuat instruktur `11111111-1111-4111-8111-111111111111` dan peserta `22222222-2222-4222-8222-222222222222` dengan kata sandi demo `rahasia123`. |
| `personal_access_tokens` | `id`, `tokenable_type`, **`tokenable_id` UUID** (`uuidMorphs`), `name`, `token` (hash), `abilities`, `last_used_at`, `expires_at`, `timestamps` | Token Sanctum (`cbt-web`) yang dicabut saat logout. Token plaintext hanya dikembalikan sekali saat register/login. `tokenable_id` mengikuti tipe `users.id` setelah konversi UUID. |
| `courses` | `id` UUID, `judul`, `deskripsi` (nullable), `instruktur_id` UUID (FK ke `users`), `timestamps` | Kursus internal; instruktur hanya mengakses kursus miliknya. Contoh seeder: `33333333-3333-4333-8333-333333333333`. |
| `course_participants` | `id` UUID, `course_id` UUID (FK), `user_id` UUID (FK), `timestamps` | Pasangan `(course_id, user_id)` unik; contoh seeder memasukkan peserta demo ke kursus demo. |
| `external_references` | `id` UUID, `entity_type`, `entity_id` UUID, `external_system` (default `lms`), `external_id` (nullable), `timestamps` | Unik per `(entity_type, entity_id, external_system)`; belum ada endpoint yang memakainya. Lihat §6. |

Pemetaan peran saat migrasi ke LMS (Q12, **bukan** keputusan dosen dan bukan perilaku aktif): `instruktur` → `Dosen`, `peserta` → `Mahasiswa`. Tabel-tabel ini tidak menambah atau mengunci keputusan Q01–Q11; tidak ada kolom bertema ujian yang dipindahkan ke sini. Kontrak endpoint terkait ada di `openapi.yaml` dan diuji oleh `tests/Feature/AuthTest.php`.

---

## 6. Referensi eksternal untuk migrasi

Tabel `external_references` (`database/migrations/2026_12_04_000005_create_external_references_table.php`, model `App\Models\ExternalReference`) adalah satu-satunya tempat menyimpan padanan identitas LMS. Tidak ada endpoint, seeder, atau rute yang mengisinya pada fase pengujian: tabel sengaja kosong dan hanya menyiapkan *seam* untuk Q12.

Spesifikasi §8.3 menetapkan nilai `entity_type` **`assessment|attempt|user|course`**. Tabel di bawah mengikuti daftar tersebut dan menambah satu ekstensi yang disengaja: `schedule` dipakai `cbt-api` untuk padanan `id_jadwal` (masih bagian Q12, belum diputus dan belum dipakai rute mana pun).

| Entitas internal | `entity_type` | Padanan pada `external_id` |
|---|---|---|
| `users` | `user` | `id_user` / `id_mahasiswa` |
| `courses` | `course` | `id_mk` (mata kuliah) |
| `courses` | `schedule` | `id_jadwal` (ekstensi `cbt-api`, bukan nilai §8.3) |
| `assessments` | `assessment` | `id_tugas` |
| `exam_attempts` | `attempt` | belum ditentukan |

`external_system` bernilai `lms` sebagai nilai bawaan dan kombinasi `(entity_type, entity_id, external_system)` unik. `entity_id` adalah UUID internal (`users.id`, `courses.id`, `assessments.id`, atau `exam_attempts.id`), sedangkan `external_id` adalah string ID LMS yang nullable. Baris `user` dan `attempt` mengikuti §8.3 tetapi belum dipakai endpoint; `schedule` adalah tambahan `cbt-api` untuk `id_jadwal`, bukan keputusan dosen. Pemetaan lanjutan kelak (`exam_results.final_score` → nilai akhir di LMS, token internal → `user_token`) ada di `../docs/kontrak-migrasi-lms.md` — analisis penulis, **bukan** keputusan dosen. Tidak ada koneksi maupun panggilan ke LMS pada fase ini; alur lama di sisi LMS tetap utuh dan tidak diubah dari repositori ini.

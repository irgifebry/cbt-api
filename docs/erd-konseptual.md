# Entity Relationship Diagram (ERD) Konseptual — CBT API

Dokumen ini mendokumentasikan pemodelan data konseptual untuk REST API Computer Based Test (CBT) mandiri U-Cademy, mengacu pada **PRD Bab 9**.

> **Status Skema:** Konseptual dan fisik (*schema skeleton*). Tabel-tabel di bawah ini sudah dibuat oleh `database/migrations/2026_11_28_000001_create_cbt_schema_skeleton.php`. Kolom yang berkaitan dengan Q01–Q12 sengaja `nullable` dan tanpa nilai bawaan: skema menyimpan struktur, **bukan keputusan dosen**. Lihat §4.

---

## 1. Diagram Relasi Entitas (Mermaid)

```mermaid
erDiagram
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
        string course_id "ID referensi short course"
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
        string user_id "ID referensi peserta"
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
        string graded_by "ID referensi instruktur penilai"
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

---

## 3. Aturan Desain Basis Data
1. **Pemisahan Basis Data:** Menggunakan basis data mandiri SQLite lokal (dapat dikonfigurasi ke RDBMS lain via `.env`), tidak terhubung langsung dengan basis data LMS U-Cademy.
2. **Kerahasiaan Kunci Jawaban:** Endpoint peserta tidak boleh menyertakan kolom `is_correct` dari `question_options`.
3. **Immutability Soal Terbit:** Sesuai keputusan konsultasi, soal yang telah dipublikasikan tidak boleh diubah untuk menjaga integritas penilaian.
4. **Keamanan Berkas Jawaban:** Berkas jawaban peserta (`answer_files`) wajib disimpan di storage privat yang membutuhkan otorisasi untuk diakses, bukan direktori publik.


---

## 4. Pemetaan ke skema fisik dan batas keputusan

Migration: `database/migrations/2026_11_28_000001_create_cbt_schema_skeleton.php`. Seeder data contoh: `database/seeders/CbtSampleDataSeeder.php`. Kontrak diuji oleh `tests/Feature/CbtSchemaSkeletonTest.php`.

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

Tidak ada `check` constraint, nilai bawaan numerik, atau validasi pada kolom tersebut. `assessments.status` hanya memiliki nilai awal `draft` sebagai keadaan awal siklus, bukan keputusan Q07. Tidak ada endpoint bisnis yang memakai tabel-tabel ini sampai kontrak Bab 7 dan Q01–Q12 dikunci.

---

## 5. Tabel identitas untuk pengujian internal (di luar 10 entitas CBT)

Dua tabel berikut bukan entitas CBT Bab 9 dan tidak termasuk 10 tabel schema skeleton di atas. Keduanya mendukung autentikasi internal `cbt-api` pada fase pengujian; mode `lms` tetap *seam* migrasi, belum diaktifkan.

| Tabel | Kolom relevan | Keterangan |
|---|---|---|
| `users` | `id`, `name`, `email`, `password` (hashed), `role`, `email_verified_at`, `timestamps` | Akun internal. `role` bernilai `peserta` untuk registrasi publik; `instruktur` dibuat internal/seed. Nilai `role` tidak boleh diambil dari input registrasi. |
| `personal_access_tokens` | `id`, `tokenable_type`, `tokenable_id`, `name`, `token` (hash), `abilities`, `last_used_at`, `expires_at`, `timestamps` | Token Sanctum (`cbt-web`) yang dicabut saat logout. Token plaintext hanya dikembalikan sekali saat register/login. |

Pemetaan peran saat migrasi ke LMS (Q12, **bukan** keputusan dosen dan bukan perilaku aktif): `instruktur` → `Dosen`, `peserta` → `Mahasiswa`. Tabel-tabel ini tidak menambah atau mengunci keputusan Q01–Q11; tidak ada kolom bertema ujian yang dipindahkan ke sini. Kontrak endpoint terkait ada di `openapi.yaml` dan diuji oleh `tests/Feature/AuthTest.php`.

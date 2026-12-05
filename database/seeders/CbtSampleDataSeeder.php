<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data contoh schema skeleton memakai identitas internal cbt-api (UUID).
 *
 * UUID tetap dipakai agar pengujian bisa merujuk langsung ke akun instruktur,
 * peserta, kursus, ujian, dan attempt. Kolom keputusan Q01–Q11 sengaja dibiarkan
 * null sehingga data contoh tidak mengunci keputusan yang belum diambil dosen.
 * Pengecualian tunggal adalah bobot hubungan soal–ujian yang ditetapkan 10
 * untuk setiap soal (10 soal × 10 = total 100, sesuai batas CBT-R05).
 */
class CbtSampleDataSeeder extends Seeder
{
    private const UUID_INSTRUKTUR = '11111111-1111-4111-8111-111111111111';

    private const UUID_PESERTA = '22222222-2222-4222-8222-222222222222';

    private const UUID_KURSUS = '33333333-3333-4333-8333-333333333333';

    private const UUID_ASSESSMENT = '44444444-4444-4444-8444-444444444444';

    private const UUID_ATTEMPT = '55555555-5555-4555-8555-555555555555';

    private const UUID_PESERTA_KURSUS = '66666666-6666-4666-8666-666666666666';

    public function run(): void
    {
        $this->hapusDataLama();

        $waktu = now()->toDateTimeString();

        // Dua akun internal. Role peserta adalah default model/migrasi, jadi
        // instruktur harus dinyatakan eksplisit di sini.
        DB::table('users')->insert([
            [
                'id' => self::UUID_INSTRUKTUR,
                'name' => 'Instruktur Demo',
                'email' => 'instruktur@cbt-demo.test',
                'password' => Hash::make('rahasia123'),
                'role' => 'instruktur',
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ],
            [
                'id' => self::UUID_PESERTA,
                'name' => 'Peserta Demo',
                'email' => 'peserta@cbt-demo.test',
                'password' => Hash::make('rahasia123'),
                'role' => 'peserta',
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ],
        ]);

        DB::table('courses')->insert([
            'id' => self::UUID_KURSUS,
            'judul' => 'Kursus Demo Internal',
            'deskripsi' => 'Kursus contoh untuk pengujian CBT internal.',
            'instruktur_id' => self::UUID_INSTRUKTUR,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        DB::table('course_participants')->insert([
            'id' => self::UUID_PESERTA_KURSUS,
            'course_id' => self::UUID_KURSUS,
            'user_id' => self::UUID_PESERTA,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        // Kolom penjadwalan/kebijakan ujian sengaja tidak diisi (null).
        DB::table('assessments')->insert([
            'id' => self::UUID_ASSESSMENT,
            'title' => 'Ujian Demo Internal',
            'description' => 'Ujian contoh dengan sepuluh soal empat tipe.',
            'instructions' => 'Jawab seluruh soal yang tersedia.',
            'course_id' => self::UUID_KURSUS,
            'status' => 'draft',
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        $soal = [
            [1, 'single_choice', 'Manakah ibu kota Indonesia?'],
            [2, 'multiple_choice', 'Pilih dua pernyataan yang benar tentang CBT.'],
            [3, 'essay', 'Jelaskan tujuan CBT secara singkat.'],
            [4, 'document_upload', 'Unggah jawaban tertulis Anda.'],
            [5, 'single_choice', 'Manakah bilangan prima?'],
            [6, 'multiple_choice', 'Pilih dua warna primer.'],
            [7, 'essay', 'Jelaskan perbedaan ujian online dan CBT.'],
            [8, 'document_upload', 'Unggah bukti identitas Anda.'],
            [9, 'single_choice', 'Manakah planet terbesar?'],
            [10, 'essay', 'Jelaskan pentingnya pengawasan ujian.'],
        ];

        foreach ($soal as [$n, $tipe, $teks]) {
            DB::table('questions')->insert([
                'id' => $this->id($n),
                'question_type' => $tipe,
                'question_text' => $teks,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        }

        foreach ([
            [11, 1, 'Jakarta', 1, 1],
            [12, 1, 'Bandung', 0, 2],
            [13, 2, 'CBT dapat diselenggarakan secara mandiri.', 1, 1],
            [14, 2, 'CBT selalu memakai pengawas manusia.', 0, 2],
            [15, 2, 'Jawaban dapat disimpan otomatis.', 1, 3],
            [16, 5, 'Tujuh', 1, 1],
            [17, 5, 'Sembilan', 0, 2],
            [18, 6, 'Merah', 1, 1],
            [19, 6, 'Kuning', 1, 2],
            [20, 6, 'Hijau', 0, 3],
            // Soal 9 (pilihan tunggal) juga perlu opsi agar contoh dapat dijawab.
            [45, 9, 'Jupiter', 1, 1],
            [46, 9, 'Saturnus', 0, 2],
            [47, 9, 'Bumi', 0, 3],
        ] as [$n, $nomorSoal, $teks, $benar, $urutan]) {
            DB::table('question_options')->insert([
                'id' => $this->id($n),
                'question_id' => $this->id($nomorSoal),
                'option_text' => $teks,
                'is_correct' => $benar,
                'order_number' => $urutan,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        }

        foreach ($soal as [$n]) {
            DB::table('assessment_questions')->insert([
                'id' => $this->id(20 + $n),
                'assessment_id' => self::UUID_ASSESSMENT,
                'question_id' => $this->id($n),
                'weight' => 10,
                'order_number' => $n,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        }

        // Status, waktu mulai/kedaluwarsa, nomor attempt, dan urutan soal
        // tidak diisi karena termasuk kolom keputusan Q01–Q11.
        DB::table('exam_attempts')->insert([
            'id' => self::UUID_ATTEMPT,
            'assessment_id' => self::UUID_ASSESSMENT,
            'user_id' => self::UUID_PESERTA,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        foreach ($soal as [$n]) {
            DB::table('attempt_answers')->insert([
                'id' => $this->id(30 + $n),
                'attempt_id' => self::UUID_ATTEMPT,
                'question_id' => $this->id($n),
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        }

        // Berkas contoh untuk soal unggah dokumen (soal ke-4).
        DB::table('answer_files')->insert([
            'id' => $this->id(41),
            'answer_id' => $this->id(34),
            'original_filename' => 'jawaban-contoh.txt',
            'storage_path' => 'private/cbt-demo/jawaban-contoh.txt',
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        // Nilai, hasil akhir, dan metadata proctor sengaja null.
        DB::table('question_grades')->insert([
            'id' => $this->id(42),
            'answer_id' => $this->id(33),
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        DB::table('exam_results')->insert([
            'id' => $this->id(43),
            'attempt_id' => self::UUID_ATTEMPT,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        DB::table('proctor_events')->insert([
            'id' => $this->id(44),
            'attempt_id' => self::UUID_ATTEMPT,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);
    }

    /**
     * Hapus data lama berprefiks sample- dan data contoh ber-UUID tetap agar
     * seeder aman dijalankan dua kali. Urutan child → parent menjaga FK SQLite.
     */
    private function hapusDataLama(): void
    {
        $uuidDemo = [self::UUID_INSTRUKTUR, self::UUID_PESERTA];

        // Token dan sesi lama milik akun demo harus ikut terhapus agar token
        // yang sudah dicabut tidak tetap valid dan sesi lama tidak tersisa.
        DB::table('personal_access_tokens')
            ->whereIn('tokenable_id', $uuidDemo)
            ->delete();

        DB::table('sessions')
            ->whereIn('user_id', $uuidDemo)
            ->delete();

        $uuidTetap = [
            self::UUID_ATTEMPT,
            self::UUID_ASSESSMENT,
            self::UUID_KURSUS,
            self::UUID_PESERTA_KURSUS,
            self::UUID_INSTRUKTUR,
            self::UUID_PESERTA,
        ];

        foreach (range(1, 47) as $n) {
            $uuidTetap[] = $this->id($n);
        }

        foreach ([
            'proctor_events',
            'exam_results',
            'question_grades',
            'answer_files',
            'attempt_answers',
            'exam_attempts',
            'assessment_questions',
            'question_options',
            'questions',
            'assessments',
            'course_participants',
            'courses',
            'users',
        ] as $table) {
            DB::table($table)
                ->where('id', 'like', 'sample-%')
                ->orWhereIn('id', $uuidTetap)
                ->delete();
        }
    }

    /** ID deterministik berbentuk UUID v4 agar dapat dihapus dan disisipkan ulang. */
    private function id(int $n): string
    {
        return sprintf('%08d-0000-4000-8000-%012d', $n, $n);
    }
}

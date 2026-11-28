<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh untuk schema skeleton. Kolom yang terkait Q01–Q12 sengaja null.
 */
class CbtSampleDataSeeder extends Seeder
{
    public function run(): void
    {
        $tables = [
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
        ];

        foreach ($tables as $table) {
            DB::table($table)->where('id', 'like', 'sample-%')->delete();
        }

        $waktu = now()->toDateTimeString();

        DB::table('assessments')->insert([
            'id' => 'sample-assessment-1',
            'title' => 'Contoh Ujian CBT',
            'description' => 'Ujian contoh untuk demonstrasi skema.',
            'instructions' => 'Jawab seluruh soal yang tersedia.',
            'course_id' => 'sample-course-1',
            'status' => 'draft',
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        $soal = [
            ['sample-soal-1', 'single_choice', 'Manakah ibu kota Indonesia?'],
            ['sample-soal-2', 'essay', 'Jelaskan tujuan CBT secara singkat.'],
            ['sample-soal-3', 'multiple_choice', 'Pilih dua pernyataan yang benar.'],
            ['sample-soal-4', 'document_upload', 'Unggah jawaban tertulis Anda.'],
        ];

        foreach ($soal as [$id, $tipe, $teks]) {
            DB::table('questions')->insert([
                'id' => $id,
                'question_type' => $tipe,
                'question_text' => $teks,
                'explanation' => null,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        }

        foreach ([
            ['sample-opsi-1a', 'sample-soal-1', 'Jakarta', 1, 1],
            ['sample-opsi-1b', 'sample-soal-1', 'Bandung', 0, 2],
            ['sample-opsi-3a', 'sample-soal-3', 'CBT dapat diselenggarakan secara mandiri.', 1, 1],
            ['sample-opsi-3b', 'sample-soal-3', 'CBT selalu memakai pengawas manusia.', 0, 2],
            ['sample-opsi-3c', 'sample-soal-3', 'Jawaban dapat disimpan otomatis.', 1, 3],
        ] as [$id, $idSoal, $teks, $benar, $urutan]) {
            DB::table('question_options')->insert([
                'id' => $id,
                'question_id' => $idSoal,
                'option_text' => $teks,
                'is_correct' => $benar,
                'order_number' => $urutan,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        }

        foreach ($soal as $index => [$id]) {
            DB::table('assessment_questions')->insert([
                'id' => 'sample-hub-'.($index + 1),
                'assessment_id' => 'sample-assessment-1',
                'question_id' => $id,
                'weight' => 25,
                'order_number' => $index + 1,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        }

        DB::table('exam_attempts')->insert([
            'id' => 'sample-attempt-1',
            'assessment_id' => 'sample-assessment-1',
            'user_id' => 'peserta-contoh-1',
            'started_at' => $waktu,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        foreach ([
            ['sample-jawaban-1', 'sample-soal-1', null, json_encode(['sample-opsi-1a'])],
            ['sample-jawaban-2', 'sample-soal-2', 'Jawaban esai contoh.', null],
            ['sample-jawaban-3', 'sample-soal-3', null, json_encode(['sample-opsi-3a', 'sample-opsi-3c'])],
            ['sample-jawaban-4', 'sample-soal-4', null, null],
        ] as [$id, $idSoal, $teks, $opsi]) {
            DB::table('attempt_answers')->insert([
                'id' => $id,
                'attempt_id' => 'sample-attempt-1',
                'question_id' => $idSoal,
                'text_answer' => $teks,
                'selected_options' => $opsi,
                'answered_at' => $waktu,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        }

        DB::table('answer_files')->insert([
            'id' => 'sample-berkas-1',
            'answer_id' => 'sample-jawaban-4',
            'original_filename' => 'contoh.txt',
            'storage_path' => 'private/sample/contoh.txt',
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        DB::table('question_grades')->insert([
            'id' => 'sample-nilai-1',
            'answer_id' => 'sample-jawaban-2',
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        DB::table('exam_results')->insert([
            'id' => 'sample-hasil-1',
            'attempt_id' => 'sample-attempt-1',
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        DB::table('proctor_events')->insert([
            'id' => 'sample-proctor-1',
            'attempt_id' => 'sample-attempt-1',
            'event_type' => 'tab_hidden',
            'event_timestamp' => $waktu,
            'metadata' => json_encode(['sumber' => 'demo']),
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);
    }
}

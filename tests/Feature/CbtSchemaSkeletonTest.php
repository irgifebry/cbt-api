<?php

namespace Tests\Feature;

use Database\Seeders\CbtSampleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Mengunci bahwa skema fisik CBT hanya menyimpan struktur, bukan keputusan Q01–Q12.
 */
class CbtSchemaSkeletonTest extends TestCase
{
    use RefreshDatabase;

    private const TABLES = [
        'assessments',
        'questions',
        'question_options',
        'assessment_questions',
        'exam_attempts',
        'attempt_answers',
        'answer_files',
        'question_grades',
        'exam_results',
        'proctor_events',
    ];

    private const DECISION_COLUMNS = [
        'assessments' => ['start_time', 'end_time', 'duration_minutes', 'max_attempts', 'passing_grade', 'result_visibility'],
        'assessment_questions' => ['weight'],
        'exam_attempts' => ['attempt_number', 'started_at', 'expires_at', 'submitted_at', 'status', 'question_order'],
        'attempt_answers' => ['text_answer', 'selected_options', 'answered_at'],
        'answer_files' => ['file_mime', 'file_size_bytes'],
        'question_grades' => ['score', 'feedback', 'graded_by', 'graded_at'],
        'exam_results' => ['final_score', 'is_passed', 'grading_status', 'finalized_at'],
        'proctor_events' => ['event_type', 'event_timestamp', 'metadata'],
    ];

    public function test_all_cbt_tables_and_foreign_keys_exist(): void
    {
        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} harus ada");
        }

        $children = [
            'question_options' => 'questions',
            'assessment_questions' => 'assessments',
            'exam_attempts' => 'assessments',
            'attempt_answers' => 'exam_attempts',
            'answer_files' => 'attempt_answers',
            'question_grades' => 'attempt_answers',
            'exam_results' => 'exam_attempts',
            'proctor_events' => 'exam_attempts',
        ];

        foreach ($children as $child => $parent) {
            $foreignKeys = DB::select("PRAGMA foreign_key_list('{$child}')");
            $this->assertNotEmpty($foreignKeys, "{$child} harus memiliki foreign key");
            $this->assertContains(
                $parent,
                array_map(fn ($key) => $key->table, $foreignKeys),
                "{$child} harus merujuk ke {$parent}"
            );
        }
    }

    public function test_sample_seeder_is_idempotent(): void
    {
        $this->seed(CbtSampleDataSeeder::class);
        $this->seed(CbtSampleDataSeeder::class);

        $this->assertSame(10, DB::table('questions')->count());
        $this->assertSame(1, DB::table('assessments')->count());
        $this->assertSame(1, DB::table('exam_attempts')->count());
        $this->assertGreaterThan(0, DB::table('question_options')->where('is_correct', 1)->count());
    }

    public function test_open_decision_columns_are_nullable_without_defaults(): void
    {
        foreach (self::DECISION_COLUMNS as $table => $names) {
            $info = DB::select("PRAGMA table_info('{$table}')");
            $byName = [];
            foreach ($info as $column) {
                $byName[$column->name] = $column;
            }

            foreach ($names as $name) {
                $this->assertArrayHasKey($name, $byName, "{$table}.{$name} harus ada");
                $this->assertSame(0, (int) $byName[$name]->notnull, "{$table}.{$name} harus nullable");
                $this->assertNull($byName[$name]->dflt_value, "{$table}.{$name} tidak boleh punya default");
            }
        }
    }

    public function test_seeder_tidak_mengunci_nilai_kolom_keputusan(): void
    {
        $this->seed(CbtSampleDataSeeder::class);

        foreach (self::DECISION_COLUMNS as $table => $names) {
            foreach ($names as $name) {
                if ($table === 'assessment_questions' && $name === 'weight') {
                    continue; // Bobot 10 per soal (total 100) ditetapkan eksplisit; skemanya tetap nullable tanpa default.
                }

                $this->assertSame(
                    0,
                    DB::table($table)->whereNotNull($name)->count(),
                    "{$table}.{$name} harus null pada data contoh"
                );
            }
        }
    }
}

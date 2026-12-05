<?php

namespace Tests\Feature;

use Database\Seeders\CbtSampleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Data contoh CBT memakai identitas internal cbt-api (UUID), bukan prefiks sample-.
 */
class CbtIndependentSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_memakai_akun_dan_kursus_internal_tanpa_sample(): void
    {
        $this->seed(CbtSampleDataSeeder::class);
        $this->assertDatabaseHas('users', ['id' => '11111111-1111-4111-8111-111111111111', 'role' => 'instruktur']);
        $this->assertDatabaseHas('users', ['id' => '22222222-2222-4222-8222-222222222222', 'role' => 'peserta']);
        $this->assertDatabaseHas('courses', ['id' => '33333333-3333-4333-8333-333333333333']);
        $this->assertDatabaseHas('course_participants', [
            'course_id' => '33333333-3333-4333-8333-333333333333',
            'user_id' => '22222222-2222-4222-8222-222222222222',
        ]);
        $this->assertSame(10, DB::table('questions')->count());
        $this->assertSame(100, (int) DB::table('assessment_questions')->sum('weight'));
        $this->assertSame(0, DB::table('assessments')->where('course_id', 'like', 'sample-%')->count());

        // Soal pilihan tunggal ke-9 punya opsi dan satu kunci agar dapat dijawab.
        $soalPlanet = DB::table('questions')->where('question_text', 'Manakah planet terbesar?')->first();
        $this->assertNotNull($soalPlanet);
        $this->assertGreaterThanOrEqual(
            2,
            DB::table('question_options')->where('question_id', $soalPlanet->id)->count()
        );
        $this->assertSame(
            1,
            DB::table('question_options')->where('question_id', $soalPlanet->id)->where('is_correct', 1)->count()
        );

        $this->seed(CbtSampleDataSeeder::class);
        $this->assertSame(10, DB::table('questions')->count());
        $this->assertSame(1, DB::table('courses')->count());
    }
}

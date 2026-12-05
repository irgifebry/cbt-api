<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CbtSampleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

        // Tidak boleh ada ID legasi sample-* di tabel mana pun yang di-seed.
        foreach ([
            'users',
            'courses',
            'course_participants',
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
        ] as $table) {
            $this->assertSame(
                0,
                DB::table($table)->where('id', 'like', 'sample-%')->count(),
                "Tabel {$table} mengandung ID sample-*"
            );
        }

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

    public function test_seed_ulang_menghapus_token_dan_sesi_lama_akun_demo(): void
    {
        $demo = '11111111-1111-4111-8111-111111111111';
        $lain = (string) Str::uuid();
        $waktu = now()->toDateTimeString();

        $this->seed(CbtSampleDataSeeder::class);

        foreach ([[$demo, 'a'], [$lain, 'b']] as [$userId, $tokenChar]) {
            DB::table('personal_access_tokens')->insert([
                'tokenable_type' => User::class,
                'tokenable_id' => $userId,
                'name' => 'cbt-web',
                'token' => str_repeat($tokenChar, 64),
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
            DB::table('sessions')->insert([
                'id' => Str::random(40),
                'user_id' => $userId,
                'payload' => '',
                'last_activity' => time(),
            ]);
        }

        $this->seed(CbtSampleDataSeeder::class);

        $this->assertSame(0, DB::table('personal_access_tokens')->where('tokenable_id', $demo)->count());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $demo)->count());
        $this->assertSame(1, DB::table('personal_access_tokens')->where('tokenable_id', $lain)->count());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $lain)->count());
    }
}

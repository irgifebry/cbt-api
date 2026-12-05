<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Identitas internal cbt-api memakai UUID, termasuk kolom yang merujuk ke users.
 * RefreshDatabase menjalankan migrate:fresh sebelum setiap rangkaian test,
 * sehingga skema yang diuji adalah hasil migrasi dari basis data kosong.
 */
class UuidUsersTest extends TestCase
{
    use RefreshDatabase;

    private const UUID_INSTRUKTUR = '11111111-1111-4111-8111-111111111111';

    private const UUID_PESERTA = '22222222-2222-4222-8222-222222222222';

    private const UUID_KURSUS = '33333333-3333-4333-8333-333333333333';

    private const UUID_PESERTA_KURSUS = '66666666-6666-4666-8666-666666666666';

    public function test_kolom_identitas_internal_bertipe_string_uuid(): void
    {
        $jenis = [
            'users.id' => Schema::getColumnType('users', 'id'),
            'sessions.user_id' => Schema::getColumnType('sessions', 'user_id'),
            'personal_access_tokens.tokenable_id' => Schema::getColumnType('personal_access_tokens', 'tokenable_id'),
        ];

        foreach ($jenis as $kolom => $tipe) {
            $this->assertContains(
                strtolower($tipe),
                ['uuid', 'varchar', 'char', 'string', 'text'],
                "{$kolom} harus bertipe teks/UUID, bukan numerik (dapat: {$tipe})"
            );
        }
    }

    public function test_user_uuid_dapat_dipakai_sebagai_foreign_key_kursus_dan_peserta(): void
    {
        $waktu = now()->toDateTimeString();

        DB::table('users')->insert([
            'id' => self::UUID_INSTRUKTUR,
            'name' => 'Instruktur Uji',
            'email' => 'instruktur-uuid@example.test',
            'password' => 'hash',
            'role' => 'instruktur',
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        DB::table('users')->insert([
            'id' => self::UUID_PESERTA,
            'name' => 'Peserta Uji',
            'email' => 'peserta-uuid@example.test',
            'password' => 'hash',
            'role' => 'peserta',
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        DB::table('courses')->insert([
            'id' => self::UUID_KURSUS,
            'judul' => 'Kursus Uji UUID',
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

        $this->assertDatabaseHas('users', ['id' => self::UUID_INSTRUKTUR]);
        $this->assertDatabaseHas('courses', ['id' => self::UUID_KURSUS, 'instruktur_id' => self::UUID_INSTRUKTUR]);
        $this->assertDatabaseHas('course_participants', [
            'course_id' => self::UUID_KURSUS,
            'user_id' => self::UUID_PESERTA,
        ]);
    }

    public function test_user_baru_mendapat_uuid_otomatis_dan_token_sanctum_menyimpannya(): void
    {
        $user = User::create([
            'name' => 'Peserta Otomatis',
            'email' => 'peserta-otomatis@example.test',
            'password' => 'hash',
        ]);

        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            (string) $user->id
        );

        $user->createToken('cbt-web');

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'cbt-web',
        ]);
    }
}

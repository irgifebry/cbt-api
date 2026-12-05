<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Mengunci struktur kursus internal, peserta, dan seam referensi eksternal.
 * Tidak ada endpoint yang memakai tabel-tabel ini pada tahap ini.
 */
class CourseStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_courses_dan_peserta_kursus_terdapat_dan_terikat_user(): void
    {
        $this->assertTrue(Schema::hasTable('courses'));
        $this->assertTrue(Schema::hasTable('course_participants'));
        $this->assertTrue(method_exists(Course::class, 'scopeForInstructor'));
        $this->assertNotEmpty(DB::select("PRAGMA foreign_key_list('course_participants')"));
        $this->assertTrue(Schema::hasTable('external_references'));
        $this->assertSame(0, DB::table('external_references')->count());
    }

    public function test_scope_for_instructor_hanya_mengembalikan_kursus_miliknya(): void
    {
        $instruktur1 = User::factory()->create(['role' => 'instruktur']);
        $instruktur2 = User::factory()->create(['role' => 'instruktur']);

        $kursus1 = (string) Str::uuid();
        $kursus2 = (string) Str::uuid();
        $waktu = now()->toDateTimeString();

        DB::table('courses')->insert([
            [
                'id' => $kursus1,
                'judul' => 'Kursus Instruktur Satu',
                'instruktur_id' => $instruktur1->id,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ],
            [
                'id' => $kursus2,
                'judul' => 'Kursus Instruktur Dua',
                'instruktur_id' => $instruktur2->id,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ],
        ]);

        // scopeForInstructor adalah method non-statik; pemanggilannya lewat
        // builder (Course::forInstructor) atau langsung dengan builder sebagai
        // argumen pertama, bukan Course::scopeForInstructor(...) statik.
        $query = Course::query();
        (new Course)->scopeForInstructor($query, $instruktur1->id);

        $hasil = $query->get();
        $this->assertCount(1, $hasil);
        $this->assertSame($kursus1, $hasil->first()->id);
        $this->assertSame('Kursus Instruktur Satu', $hasil->first()->judul);
        $this->assertSame(1, Course::forInstructor($instruktur1->id)->count());
        $this->assertSame(1, Course::forInstructor($instruktur2->id)->count());
    }
}

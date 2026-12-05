<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
        $this->assertTrue(method_exists(\App\Models\Course::class, 'scopeForInstructor'));
        $this->assertNotEmpty(DB::select("PRAGMA foreign_key_list('course_participants')"));
        $this->assertTrue(Schema::hasTable('external_references'));
        $this->assertSame(0, DB::table('external_references')->count());
    }
}

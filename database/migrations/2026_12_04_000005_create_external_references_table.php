<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seam migrasi: menyimpan ID LMS kelak tanpa mengubah kolom inti CBT.
 * Tabel ini belum dipakai endpoint mana pun pada fase pengujian.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_references', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('entity_type');
            $table->uuid('entity_id');
            $table->string('external_system')->default('lms');
            $table->string('external_id')->nullable();
            $table->timestamps();

            $table->unique(['entity_type', 'entity_id', 'external_system']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_references');
    }
};

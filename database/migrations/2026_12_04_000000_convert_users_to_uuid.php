<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Konversi identitas internal cbt-api dari bilangan ke UUID.
 *
 * Urutan migrasi penting: berkas ini (...000000) berjalan setelah migrasi bawaan
 * Laravel 0001_... yang membuat users/sessions, tetapi sebelum ...000001 yang
 * membuat personal_access_tokens dan ...000002 yang menambah users.role.
 * Karena SQLite tidak dapat mengubah tipe kolom secara in-place, tabel yang
 * sudah ada dibangun ulang (drop/create) di dalam transaksi. Objek yang belum
 * ada pada saat ini ditangani oleh migrasi berikutnya: ...000001 membuat
 * personal_access_tokens dengan uuidMorphs dan ...000002 menambah role.
 * Cabang hasTable/hasColumn di bawah juga menjaga tipe UUID tetap benar jika
 * migrasi ini dijalankan pada basis data yang sudah memiliki objek tersebut.
 *
 * Tidak ada konversi data: pada tahap ini basis data selalu kosong (migrate:fresh).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $this->rebuildUsers(true);

            if (Schema::hasTable('sessions')) {
                $this->rebuildSessions(true);
            }

            if (Schema::hasTable('personal_access_tokens')) {
                $this->rebuildPersonalAccessTokens(true);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $this->rebuildUsers(false);

            if (Schema::hasTable('sessions')) {
                $this->rebuildSessions(false);
            }

            if (Schema::hasTable('personal_access_tokens')) {
                $this->rebuildPersonalAccessTokens(false);
            }
        });
    }

    private function rebuildUsers(bool $uuid): void
    {
        // role ditambahkan oleh ...000002, jadi belum ada pada migrate:fresh.
        $punyaRole = Schema::hasColumn('users', 'role');

        Schema::drop('users');
        Schema::create('users', function (Blueprint $table) use ($uuid, $punyaRole) {
            if ($uuid) {
                $table->uuid('id')->primary();
            } else {
                $table->id();
            }

            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();

            if ($punyaRole) {
                $table->string('role')->default('peserta')->index();
            }

            $table->timestamps();
        });
    }

    private function rebuildSessions(bool $uuid): void
    {
        Schema::drop('sessions');
        Schema::create('sessions', function (Blueprint $table) use ($uuid) {
            $table->string('id')->primary();

            if ($uuid) {
                $table->uuid('user_id')->nullable()->index();
            } else {
                $table->foreignId('user_id')->nullable()->index();
            }

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    private function rebuildPersonalAccessTokens(bool $uuid): void
    {
        Schema::drop('personal_access_tokens');
        Schema::create('personal_access_tokens', function (Blueprint $table) use ($uuid) {
            $table->id();

            if ($uuid) {
                $table->uuidMorphs('tokenable');
            } else {
                $table->numericMorphs('tokenable');
            }

            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }
};

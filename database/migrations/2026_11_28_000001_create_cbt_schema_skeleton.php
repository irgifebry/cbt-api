<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema fisik CBT sebagai skeleton: struktur tanpa kebijakan Q01–Q12.
 * Kolom yang menyangkut keputusan terbuka sengaja nullable dan tanpa default.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('instructions')->nullable();
            $table->string('course_id')->nullable();
            $table->timestamp('start_time')->nullable();
            $table->timestamp('end_time')->nullable();
            $table->integer('duration_minutes')->nullable();
            $table->integer('max_attempts')->nullable();
            $table->decimal('passing_grade', 5, 2)->nullable();
            $table->string('result_visibility')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('question_type');
            $table->text('question_text');
            $table->text('explanation')->nullable();
            $table->timestamps();
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('question_id')->index();
            $table->text('option_text');
            $table->boolean('is_correct')->default(false);
            $table->integer('order_number')->default(0);
            $table->timestamps();

            $table->foreign('question_id')->references('id')->on('questions')->cascadeOnDelete();
        });

        Schema::create('assessment_questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('assessment_id')->index();
            $table->uuid('question_id')->index();
            $table->decimal('weight', 5, 2)->nullable();
            $table->integer('order_number')->default(0);
            $table->timestamps();

            $table->foreign('assessment_id')->references('id')->on('assessments')->cascadeOnDelete();
            $table->foreign('question_id')->references('id')->on('questions')->cascadeOnDelete();
        });

        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('assessment_id')->index();
            $table->string('user_id')->nullable();
            $table->integer('attempt_number')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->string('status')->nullable();
            $table->json('question_order')->nullable();
            $table->timestamps();

            $table->foreign('assessment_id')->references('id')->on('assessments')->cascadeOnDelete();
        });

        Schema::create('attempt_answers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('attempt_id')->index();
            $table->uuid('question_id')->index();
            $table->text('text_answer')->nullable();
            $table->json('selected_options')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();

            $table->foreign('attempt_id')->references('id')->on('exam_attempts')->cascadeOnDelete();
            $table->foreign('question_id')->references('id')->on('questions')->cascadeOnDelete();
        });

        Schema::create('answer_files', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('answer_id')->index();
            $table->string('original_filename');
            $table->string('storage_path');
            $table->string('file_mime')->nullable();
            $table->integer('file_size_bytes')->nullable();
            $table->timestamps();

            $table->foreign('answer_id')->references('id')->on('attempt_answers')->cascadeOnDelete();
        });

        Schema::create('question_grades', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('answer_id')->index();
            $table->decimal('score', 5, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->string('graded_by')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();

            $table->foreign('answer_id')->references('id')->on('attempt_answers')->cascadeOnDelete();
        });

        Schema::create('exam_results', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('attempt_id')->index();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->boolean('is_passed')->nullable();
            $table->string('grading_status')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();

            $table->foreign('attempt_id')->references('id')->on('exam_attempts')->cascadeOnDelete();
        });

        Schema::create('proctor_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('attempt_id')->index();
            $table->string('event_type')->nullable();
            $table->timestamp('event_timestamp')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->foreign('attempt_id')->references('id')->on('exam_attempts')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proctor_events');
        Schema::dropIfExists('exam_results');
        Schema::dropIfExists('question_grades');
        Schema::dropIfExists('answer_files');
        Schema::dropIfExists('attempt_answers');
        Schema::dropIfExists('exam_attempts');
        Schema::dropIfExists('assessment_questions');
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('assessments');
    }
};

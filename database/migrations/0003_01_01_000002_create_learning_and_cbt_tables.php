<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('course_class_id')->constrained('course_classes')->cascadeOnDelete();
            $table->foreignId('learning_objective_id')->nullable()->constrained('learning_objectives')->nullOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->unsignedInteger('order_index')->default(1);
            $table->boolean('is_sequential')->default(false);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'course_class_id', 'order_index']);
        });

        Schema::create('learning_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('learning_modules')->cascadeOnDelete();
            $table->string('title', 180);
            $table->string('content_type', 20)->default('text'); // text | pdf | slide | video | link
            $table->longText('body')->nullable();
            $table->string('file_path')->nullable();
            $table->string('video_url')->nullable();
            $table->string('external_url')->nullable();
            $table->unsignedInteger('order_index')->default(1);
            $table->timestamps();

            $table->index(['school_id', 'module_id']);
        });

        Schema::create('material_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('learning_materials')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['material_id', 'student_id']);
        });

        Schema::create('library_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('major_id')->nullable()->constrained('majors')->nullOnDelete();
            $table->unsignedTinyInteger('grade_level')->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('file_path')->nullable();
            $table->string('external_url')->nullable();
            $table->string('category', 32)->default('modul_ajar'); // modul_ajar | lkpd | buku_paket | job_sheet
            $table->timestamps();

            $table->index(['school_id', 'major_id', 'category']);
        });

        Schema::create('discussions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('course_class_id')->constrained('course_classes')->cascadeOnDelete();
            $table->foreignId('module_id')->nullable()->constrained('learning_modules')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('discussions')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['school_id', 'course_class_id']);
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('learning_modules')->cascadeOnDelete();
            $table->foreignId('learning_objective_id')->nullable()->constrained('learning_objectives')->nullOnDelete();
            $table->string('title', 180);
            $table->text('instructions')->nullable();
            $table->string('type', 20)->default('teori'); // teori | praktik
            $table->json('rubric_schema')->nullable();
            $table->decimal('max_score', 5, 2)->default(100);
            $table->timestamp('due_at')->nullable();
            $table->boolean('allow_late')->default(true);
            $table->unsignedTinyInteger('late_penalty_percent')->default(0);
            $table->boolean('is_remedial')->default(false);
            $table->timestamps();

            $table->index(['school_id', 'module_id']);
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->longText('submission_text')->nullable();
            $table->string('file_path')->nullable();
            $table->json('media_meta')->nullable();
            $table->text('notes')->nullable();
            $table->json('rubric_scores')->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->text('teacher_feedback')->nullable();
            $table->boolean('is_portfolio')->default(false);
            $table->string('portfolio_title', 180)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['assignment_id', 'student_id']);
            $table->index(['school_id', 'is_portfolio']);
        });

        Schema::create('question_banks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('learning_objective_id')->nullable()->constrained('learning_objectives')->nullOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->unsignedTinyInteger('grade_level')->default(10);
            $table->string('question_type', 24)->default('pg'); // pg | pg_kompleks | benar_salah | isian_singkat | esai
            $table->text('question_text');
            $table->text('code_snippet')->nullable();
            $table->string('media_path')->nullable();
            $table->json('options')->nullable();
            $table->json('correct_answer')->nullable();
            $table->decimal('points', 5, 2)->default(1);
            $table->string('review_status', 20)->default('approved'); // draft | approved | revision
            $table->timestamps();

            $table->index(['school_id', 'subject_id', 'question_type']);
        });

        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('course_class_id')->constrained('course_classes')->cascadeOnDelete();
            $table->foreignId('module_id')->nullable()->constrained('learning_modules')->nullOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('exam_type', 20)->default('kuis'); // kuis | pts | pas | ukk | remedial
            $table->string('token', 6);
            $table->unsignedSmallInteger('duration_minutes')->default(60);
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->boolean('shuffle_questions')->default(true);
            $table->boolean('shuffle_options')->default(true);
            $table->unsignedTinyInteger('max_attempts')->default(1);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'course_class_id', 'exam_type']);
        });

        Schema::create('exam_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('question_bank_id')->constrained('question_banks')->cascadeOnDelete();
            $table->unsignedInteger('order_index')->default(1);
            $table->decimal('points_override', 5, 2)->nullable();
            $table->timestamps();

            $table->unique(['exam_id', 'question_bank_id']);
        });

        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->json('question_order')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('submitted_at')->nullable();
            $table->json('answers')->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->boolean('needs_manual_grading')->default(false);
            $table->unsignedInteger('tab_switch_count')->default(0);
            $table->string('status', 20)->default('in_progress'); // in_progress | submitted | graded
            $table->timestamps();

            $table->index(['school_id', 'exam_id', 'student_id']);
        });

        Schema::create('remedial_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('course_class_id')->constrained('course_classes')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('learning_objective_id')->nullable()->constrained('learning_objectives')->nullOnDelete();
            $table->string('source_type', 20); // exam | assignment
            $table->unsignedBigInteger('source_id');
            $table->decimal('initial_score', 5, 2);
            $table->decimal('kktp', 5, 2);
            $table->decimal('remedial_score', 5, 2)->nullable();
            $table->string('status', 24)->default('perlu_remedial'); // perlu_remedial | sedang_remedial | tuntas
            $table->foreignId('remedial_exam_id')->nullable()->constrained('exams')->nullOnDelete();
            $table->foreignId('remedial_assignment_id')->nullable()->constrained('assignments')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'student_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remedial_records');
        Schema::dropIfExists('exam_attempts');
        Schema::dropIfExists('exam_questions');
        Schema::dropIfExists('exams');
        Schema::dropIfExists('question_banks');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('discussions');
        Schema::dropIfExists('library_resources');
        Schema::dropIfExists('material_progress');
        Schema::dropIfExists('learning_materials');
        Schema::dropIfExists('learning_modules');
    }
};

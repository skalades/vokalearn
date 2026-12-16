<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subject_final_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('course_class_id')->constrained('course_classes')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->decimal('formative_score', 5, 2)->default(0);
            $table->decimal('summative_score', 5, 2)->default(0);
            $table->decimal('pts_score', 5, 2)->default(0);
            $table->decimal('pas_score', 5, 2)->default(0);
            $table->decimal('attendance_score', 5, 2)->default(100);
            $table->decimal('numeric_score', 5, 2)->default(0);
            $table->text('competency_description')->nullable();
            $table->string('status', 20)->default('draft'); // draft | submitted | locked
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();

            $table->unique(['course_class_id', 'academic_year_id', 'student_id'], 'uk_final_grade_course_year_student');
            $table->index(['school_id', 'academic_year_id', 'status']);
        });

        Schema::create('report_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('homeroom_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->string('phase', 2)->default('E'); // E | F
            $table->unsignedSmallInteger('sick_days')->default(0);
            $table->unsignedSmallInteger('permission_days')->default(0);
            $table->unsignedSmallInteger('absent_days')->default(0);
            $table->json('extracurriculars')->nullable();
            $table->json('achievements')->nullable();
            $table->json('pkl_summary')->nullable();
            $table->text('homeroom_notes')->nullable();
            $table->string('promotion_decision', 30)->nullable(); // naik_kelas | tinggal_kelas | lulus | lanjut_semester
            $table->string('verification_token', 64)->unique();
            $table->timestamp('published_at')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamps();

            $table->unique(['academic_year_id', 'student_id']);
            $table->index(['school_id', 'class_id']);
        });

        Schema::create('p5_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->unsignedTinyInteger('grade_level')->default(10);
            $table->string('theme', 150);
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->json('dimensions');
            $table->foreignId('coordinator_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'academic_year_id', 'grade_level']);
        });

        Schema::create('p5_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('p5_project_id')->constrained('p5_projects')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->json('dimension_scores');
            $table->string('predicate', 8)->default('BSH'); // MB | SB | BSH | SAB
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['p5_project_id', 'student_id']);
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('major_id')->constrained('majors')->restrictOnDelete();
            $table->string('title', 180);
            $table->string('competency_unit', 200)->nullable();
            $table->string('predicate', 40)->default('Kompeten');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by_kajur')->nullable()->constrained('users')->nullOnDelete();
            $table->string('verification_token', 64)->unique();
            $table->timestamp('issued_at')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'student_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80);
            $table->string('auditable_type', 120)->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['school_id', 'action', 'created_at']);
        });

        Schema::create('whatsapp_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->string('recipient_phone', 30);
            $table->string('recipient_name', 120)->nullable();
            $table->string('category', 40)->default('general');
            $table->text('message');
            $table->string('status', 20)->default('queued'); // queued | sent | failed
            $table->text('provider_response')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_logs');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('p5_assessments');
        Schema::dropIfExists('p5_projects');
        Schema::dropIfExists('report_cards');
        Schema::dropIfExists('subject_final_grades');
    }
};

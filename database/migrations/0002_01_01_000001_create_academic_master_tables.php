<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name', 20); // e.g. 2026/2027
            $table->string('semester', 16)->default('ganjil'); // ganjil | genap
            $table->boolean('is_active')->default(false);
            $table->timestamp('report_release_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'is_active']);
        });

        Schema::create('academic_holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->date('holiday_date');
            $table->string('name', 150);
            $table->string('type', 32)->default('libur_nasional'); // libur_nasional | libur_sekolah | ujian
            $table->timestamps();

            $table->unique(['school_id', 'holiday_date']);
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title', 180);
            $table->text('body');
            $table->json('target_roles')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'published_at']);
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nip', 40)->nullable();
            $table->string('nuptk', 40)->nullable();
            $table->string('specialization', 120)->nullable();
            $table->timestamps();

            $table->index(['school_id', 'nip']);
        });

        Schema::create('majors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name', 150);
            $table->unsignedTinyInteger('program_duration_years')->default(3); // 3 or 4
            $table->foreignId('head_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'code']);
        });

        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('major_id')->constrained('majors')->restrictOnDelete();
            $table->foreignId('homeroom_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->unsignedTinyInteger('grade_level'); // 10, 11, 12, 13
            $table->string('name', 60);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'grade_level']);
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('major_id')->constrained('majors')->restrictOnDelete();
            $table->foreignId('current_class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignId('parent_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nis', 30);
            $table->string('nisn', 30)->unique();
            $table->unsignedSmallInteger('entry_year')->default(2025);
            $table->string('status', 20)->default('aktif'); // aktif | lulus | pindah | keluar
            $table->boolean('is_on_pkl')->default(false);
            $table->string('pkl_company_name', 150)->nullable();
            $table->date('pkl_started_at')->nullable();
            $table->date('pkl_ended_at')->nullable();
            $table->string('parent_phone_wa', 30)->nullable();
            $table->json('face_descriptor')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'current_class_id', 'status']);
        });

        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->string('status', 24)->default('aktif'); // aktif | naik_kelas | tinggal_kelas | lulus | mutasi
            $table->timestamp('promoted_at')->nullable();
            $table->timestamps();

            $table->unique(['academic_year_id', 'student_id']);
            $table->index(['school_id', 'class_id']);
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('major_id')->nullable()->constrained('majors')->nullOnDelete();
            $table->string('code', 30);
            $table->string('name', 150);
            $table->unsignedTinyInteger('grade_level')->default(10); // 10, 11, 12, 13
            $table->string('category', 20)->default('umum'); // umum | kejuruan
            $table->unsignedTinyInteger('default_weekly_jp')->default(4);
            $table->unsignedTinyInteger('kktp')->default(75);
            $table->timestamps();

            $table->index(['school_id', 'category', 'grade_level']);
        });

        Schema::create('learning_objectives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->unsignedTinyInteger('grade_level')->default(10);
            $table->string('code', 30);
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('type', 10)->default('TP'); // CP | TP
            $table->foreignId('parent_id')->nullable()->constrained('learning_objectives')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'subject_id', 'type']);
        });

        Schema::create('lesson_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('day_group', 24)->default('senin_kamis'); // senin_kamis | jumat | sabtu
            $table->unsignedTinyInteger('slot_number');
            $table->string('label', 60)->nullable();
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_break')->default(false);
            $table->timestamps();

            $table->unique(['school_id', 'day_group', 'slot_number']);
        });

        Schema::create('course_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->restrictOnDelete();
            $table->foreignId('co_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->unsignedTinyInteger('weekly_jp')->default(4);
            $table->json('grading_weights')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['academic_year_id', 'class_id', 'subject_id'], 'uk_course_class_year_subj');
            $table->index(['school_id', 'teacher_id']);
        });

        Schema::create('class_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('course_class_id')->constrained('course_classes')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1 (Mon) .. 6 (Sat)
            $table->foreignId('start_slot_id')->constrained('lesson_slots')->restrictOnDelete();
            $table->foreignId('end_slot_id')->constrained('lesson_slots')->restrictOnDelete();
            $table->unsignedTinyInteger('jp_count')->default(2);
            $table->string('room_name', 80);
            $table->string('session_mode', 20)->default('teori'); // teori | praktik
            $table->timestamps();

            $table->index(['school_id', 'day_of_week']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_schedules');
        Schema::dropIfExists('course_classes');
        Schema::dropIfExists('lesson_slots');
        Schema::dropIfExists('learning_objectives');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('students');
        Schema::dropIfExists('classes');
        Schema::dropIfExists('majors');
        Schema::dropIfExists('teachers');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('academic_holidays');
        Schema::dropIfExists('academic_years');
    }
};

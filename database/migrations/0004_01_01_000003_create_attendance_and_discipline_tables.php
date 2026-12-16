<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->timestamp('checkin_at')->nullable();
            $table->timestamp('checkout_at')->nullable();
            $table->decimal('checkin_lat', 10, 7)->nullable();
            $table->decimal('checkin_lng', 10, 7)->nullable();
            $table->decimal('checkout_lat', 10, 7)->nullable();
            $table->decimal('checkout_lng', 10, 7)->nullable();
            $table->string('checkin_photo_path')->nullable();
            $table->string('checkout_photo_path')->nullable();
            $table->decimal('face_match_score', 5, 2)->nullable();
            $table->string('gate_status', 24)->default('hadir'); // hadir | terlambat | izin | sakit | alfa | sedang_pkl
            $table->string('final_status', 24)->default('hadir_penuh'); // hadir_penuh | terlambat | bolos_mapel | tidak_checkout | izin | sakit | alfa | sedang_pkl
            $table->unsignedTinyInteger('attended_sessions_count')->default(0);
            $table->unsignedTinyInteger('total_sessions_count')->default(0);
            $table->text('request_reason')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('approval_status', 20)->nullable(); // pending | approved | rejected
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'student_id', 'attendance_date'], 'uk_school_att_student_date');
            $table->index(['school_id', 'attendance_date', 'final_status'], 'idx_school_att_date_status');
        });

        Schema::create('class_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('course_class_id')->constrained('course_classes')->cascadeOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained('class_schedules')->nullOnDelete();
            $table->date('session_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('topic', 200)->nullable();
            $table->string('qr_token', 64)->nullable();
            $table->timestamp('qr_expires_at')->nullable();
            $table->timestamp('verified_by_teacher_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'course_class_id', 'session_date']);
        });

        Schema::create('class_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('class_session_id')->constrained('class_sessions')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('status', 24)->default('hadir'); // hadir | dispen | sakit | izin | bolos_mapel
            $table->boolean('is_gate_mismatch')->default(false);
            $table->string('checkin_method', 16)->default('guru'); // qr | guru
            $table->text('notes')->nullable();
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();

            $table->unique(['class_session_id', 'student_id']);
            $table->index(['school_id', 'is_gate_mismatch']);
        });

        Schema::create('gate_passes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('issued_by')->constrained('users')->cascadeOnDelete();
            $table->date('pass_date');
            $table->time('leave_time');
            $table->time('return_time')->nullable();
            $table->text('reason');
            $table->string('type', 24)->default('izin_keluar'); // pulang_awal | izin_keluar
            $table->string('pass_code', 16)->unique();
            $table->timestamps();

            $table->index(['school_id', 'student_id', 'pass_date']);
        });

        Schema::create('discipline_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
            $table->date('record_date');
            $table->string('category', 24); // terlambat | bolos_mapel | lainnya
            $table->unsignedSmallInteger('points')->default(5);
            $table->text('notes')->nullable();
            $table->text('counseling_action')->nullable();
            $table->timestamp('parent_summon_issued_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'student_id', 'record_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discipline_records');
        Schema::dropIfExists('gate_passes');
        Schema::dropIfExists('class_attendances');
        Schema::dropIfExists('class_sessions');
        Schema::dropIfExists('school_attendances');
    }
};

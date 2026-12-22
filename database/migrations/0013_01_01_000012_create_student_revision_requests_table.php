<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_revision_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('requested_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('request_type', 20); // biodata | grade
            $table->foreignId('subject_final_grade_id')->nullable()->constrained('subject_final_grades')->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignId('school_class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->string('target_field', 60);
            $table->text('old_value')->nullable();
            $table->text('proposed_value');
            $table->text('approved_value')->nullable();
            $table->text('reason');
            $table->string('attachment_path')->nullable();
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('reviewer_notes')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status'], 'srr_school_status_idx');
            $table->index(['student_id', 'status'], 'srr_student_status_idx');
            $table->index(['request_type', 'status'], 'srr_type_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_revision_requests');
    }
};

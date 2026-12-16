<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->unsignedBigInteger('used_storage_bytes')->default(0)->after('storage_quota_mb');
        });

        Schema::table('whatsapp_logs', function (Blueprint $table) {
            $table->string('dedup_key', 120)->nullable()->after('category');
            $table->index(['school_id', 'dedup_key'], 'idx_wa_school_dedup');
            $table->index(['school_id', 'recipient_phone', 'category', 'created_at'], 'idx_wa_school_phone_cat');
        });

        Schema::table('school_attendances', function (Blueprint $table) {
            $table->index(['school_id', 'approval_status'], 'idx_school_att_approval');
        });

        Schema::table('class_attendances', function (Blueprint $table) {
            $table->index(['school_id', 'student_id', 'status'], 'idx_class_att_student_status');
        });

        Schema::table('assignment_submissions', function (Blueprint $table) {
            $table->index(['school_id', 'student_id'], 'idx_assign_sub_student');
            $table->index(['school_id', 'graded_at'], 'idx_assign_sub_graded');
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->index(['school_id', 'status', 'needs_manual_grading'], 'idx_exam_att_grading');
            $table->index(['school_id', 'student_id', 'exam_id'], 'idx_exam_att_student_exam');
        });

        Schema::table('remedial_records', function (Blueprint $table) {
            $table->index(['school_id', 'course_class_id', 'status'], 'idx_remedial_course_status');
            $table->index(['school_id', 'remedial_exam_id', 'student_id'], 'idx_remedial_exam_student');
        });

        Schema::table('course_classes', function (Blueprint $table) {
            $table->index(['school_id', 'co_teacher_id'], 'idx_cc_co_teacher');
            $table->index(['school_id', 'class_id', 'academic_year_id'], 'idx_cc_class_year');
        });

        Schema::table('classes', function (Blueprint $table) {
            $table->index(['school_id', 'homeroom_teacher_id'], 'idx_classes_homeroom');
            $table->index(['school_id', 'major_id'], 'idx_classes_major');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->index(['school_id', 'parent_user_id'], 'idx_students_parent');
            $table->index(['school_id', 'major_id', 'status'], 'idx_students_major_status');
        });

        Schema::table('question_banks', function (Blueprint $table) {
            $table->index(['school_id', 'subject_id', 'grade_level', 'review_status'], 'idx_qb_subj_grade_review');
            $table->index(['school_id', 'review_status'], 'idx_qb_review');
        });

        Schema::table('class_sessions', function (Blueprint $table) {
            $table->index(['school_id', 'qr_token'], 'idx_sessions_qr');
        });

        Schema::table('subject_final_grades', function (Blueprint $table) {
            $table->index(['school_id', 'student_id', 'academic_year_id'], 'idx_sfg_student_year');
        });

        Schema::table('material_progress', function (Blueprint $table) {
            $table->index(['school_id', 'student_id', 'completed_at'], 'idx_mat_prog_student_done');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->index('created_at', 'idx_audit_created');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', fn (Blueprint $t) => $t->dropIndex('idx_audit_created'));
        Schema::table('material_progress', fn (Blueprint $t) => $t->dropIndex('idx_mat_prog_student_done'));
        Schema::table('subject_final_grades', fn (Blueprint $t) => $t->dropIndex('idx_sfg_student_year'));
        Schema::table('class_sessions', fn (Blueprint $t) => $t->dropIndex('idx_sessions_qr'));
        Schema::table('question_banks', function (Blueprint $t) {
            $t->dropIndex('idx_qb_subj_grade_review');
            $t->dropIndex('idx_qb_review');
        });
        Schema::table('students', function (Blueprint $t) {
            $t->dropIndex('idx_students_parent');
            $t->dropIndex('idx_students_major_status');
        });
        Schema::table('classes', function (Blueprint $t) {
            $t->dropIndex('idx_classes_homeroom');
            $t->dropIndex('idx_classes_major');
        });
        Schema::table('course_classes', function (Blueprint $t) {
            $t->dropIndex('idx_cc_co_teacher');
            $t->dropIndex('idx_cc_class_year');
        });
        Schema::table('remedial_records', function (Blueprint $t) {
            $t->dropIndex('idx_remedial_course_status');
            $t->dropIndex('idx_remedial_exam_student');
        });
        Schema::table('exam_attempts', function (Blueprint $t) {
            $t->dropIndex('idx_exam_att_grading');
            $t->dropIndex('idx_exam_att_student_exam');
        });
        Schema::table('assignment_submissions', function (Blueprint $t) {
            $t->dropIndex('idx_assign_sub_student');
            $t->dropIndex('idx_assign_sub_graded');
        });
        Schema::table('class_attendances', fn (Blueprint $t) => $t->dropIndex('idx_class_att_student_status'));
        Schema::table('school_attendances', fn (Blueprint $t) => $t->dropIndex('idx_school_att_approval'));
        Schema::table('whatsapp_logs', function (Blueprint $t) {
            $t->dropIndex('idx_wa_school_dedup');
            $t->dropIndex('idx_wa_school_phone_cat');
            $t->dropColumn('dedup_key');
        });
        Schema::table('schools', fn (Blueprint $t) => $t->dropColumn('used_storage_bytes'));
    }
};

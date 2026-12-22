<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->index(['school_id', 'nis'], 'idx_students_school_nis');
            $table->index('nis', 'idx_students_nis');
        });

        Schema::table('academic_years', function (Blueprint $table) {
            $table->unique(['school_id', 'name', 'semester'], 'uq_academic_years_school_term');
        });

        Schema::table('classes', function (Blueprint $table) {
            $table->unique(['school_id', 'name'], 'uq_classes_school_name');
        });

        Schema::table('subjects', function (Blueprint $table) {
            $table->unique(['school_id', 'code', 'grade_level'], 'uq_subjects_school_code_grade');
        });

        Schema::table('report_cards', function (Blueprint $table) {
            $table->string('headmaster_signature_path')->nullable()->after('headmaster_nip');
        });
    }

    public function down(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            $table->dropColumn('headmaster_signature_path');
        });

        Schema::table('subjects', function (Blueprint $table) {
            $table->dropUnique('uq_subjects_school_code_grade');
        });

        Schema::table('classes', function (Blueprint $table) {
            $table->dropUnique('uq_classes_school_name');
        });

        Schema::table('academic_years', function (Blueprint $table) {
            $table->dropUnique('uq_academic_years_school_term');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex('idx_students_school_nis');
            $table->dropIndex('idx_students_nis');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('gender', 4)->nullable()->after('nisn');
            $table->string('birth_place', 80)->nullable()->after('gender');
            $table->date('birth_date')->nullable()->after('birth_place');
            $table->string('religion', 30)->nullable()->after('birth_date');
            $table->string('family_status', 40)->nullable()->after('religion');
            $table->unsignedTinyInteger('child_order')->nullable()->after('family_status');
            $table->text('address')->nullable()->after('child_order');
            $table->string('phone', 30)->nullable()->after('address');
            $table->string('origin_school', 150)->nullable()->after('phone');
            $table->string('accepted_class_name', 60)->nullable()->after('origin_school');
            $table->date('accepted_date')->nullable()->after('accepted_class_name');
            $table->string('father_name', 120)->nullable()->after('accepted_date');
            $table->string('mother_name', 120)->nullable()->after('father_name');
            $table->text('parent_address')->nullable()->after('mother_name');
            $table->string('father_occupation', 100)->nullable()->after('parent_phone_wa');
            $table->string('mother_occupation', 100)->nullable()->after('father_occupation');
            $table->string('guardian_name', 120)->nullable()->after('mother_occupation');
            $table->text('guardian_address')->nullable()->after('guardian_name');
            $table->string('guardian_phone', 30)->nullable()->after('guardian_address');
            $table->string('guardian_occupation', 100)->nullable()->after('guardian_phone');
            $table->string('lck_register_number', 60)->nullable()->after('guardian_occupation');
        });

        Schema::table('subject_final_grades', function (Blueprint $table) {
            $table->text('competency_strength')->nullable()->after('numeric_score');
            $table->text('competency_guidance')->nullable()->after('competency_strength');
        });
    }

    public function down(): void
    {
        Schema::table('subject_final_grades', function (Blueprint $table) {
            $table->dropColumn(['competency_strength', 'competency_guidance']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'gender',
                'birth_place',
                'birth_date',
                'religion',
                'family_status',
                'child_order',
                'address',
                'phone',
                'origin_school',
                'accepted_class_name',
                'accepted_date',
                'father_name',
                'mother_name',
                'parent_address',
                'father_occupation',
                'mother_occupation',
                'guardian_name',
                'guardian_address',
                'guardian_phone',
                'guardian_occupation',
                'lck_register_number',
            ]);
        });
    }
};

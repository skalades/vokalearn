<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            $table->string('headmaster_title', 60)->nullable()->after('homeroom_teacher_id');
            $table->string('headmaster_name', 120)->nullable()->after('headmaster_title');
            $table->string('headmaster_nip', 40)->nullable()->after('headmaster_name');
            $table->string('issued_place', 80)->nullable()->after('promotion_decision');
            $table->date('issued_date')->nullable()->after('issued_place');
        });
    }

    public function down(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            $table->dropColumn([
                'headmaster_title',
                'headmaster_name',
                'headmaster_nip',
                'issued_place',
                'issued_date',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->json('pkl_result_summary')->nullable()->after('pkl_ended_at');
        });

        Schema::table('question_banks', function (Blueprint $table) {
            $table->text('review_notes')->nullable()->after('review_status');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('pkl_result_summary');
        });

        Schema::table('question_banks', function (Blueprint $table) {
            $table->dropColumn('review_notes');
        });
    }
};

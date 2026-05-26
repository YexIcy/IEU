<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->dropUnique(['academic_period_id', 'code']);
            $table->unique(['academic_period_id', 'program_id', 'code']);
        });

        Schema::table('course_sections', function (Blueprint $table) {
            $table->unsignedTinyInteger('session_length_hours')->nullable()->after('ends_at');
            $table->unsignedTinyInteger('periods_per_week')->nullable()->after('session_length_hours');
            $table->index(['teacher_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('course_sections', function (Blueprint $table) {
            $table->dropIndex(['teacher_id', 'status']);
            $table->dropColumn(['session_length_hours', 'periods_per_week']);
        });

        Schema::table('groups', function (Blueprint $table) {
            $table->dropUnique(['academic_period_id', 'program_id', 'code']);
            $table->unique(['academic_period_id', 'code']);
        });
    }
};

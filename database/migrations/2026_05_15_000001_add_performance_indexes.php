<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->index(['status', 'enrolled_at']);
            $table->index(['enrollment_source']);
            $table->index(['created_at']);
        });

        Schema::table('grade_entries', function (Blueprint $table) {
            $table->index(['was_submitted']);
            $table->index(['created_at']);
        });

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->index(['status']);
        });

        Schema::table('groups', function (Blueprint $table) {
            $table->index(['is_active']);
            $table->index(['semester_number']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->index(['is_active']);
            $table->index(['full_name']);
        });

        Schema::table('course_sections', function (Blueprint $table) {
            $table->index(['status']);
            $table->index(['teacher_id']);
        });

        Schema::table('grading_periods', function (Blueprint $table) {
            $table->index(['is_active']);
            $table->index(['sequence']);
        });

        Schema::table('teacher_profiles', function (Blueprint $table) {
            $table->index(['is_active']);
            $table->index(['department']);
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropIndex(['status', 'enrolled_at']);
            $table->dropIndex(['enrollment_source']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('grade_entries', function (Blueprint $table) {
            $table->dropIndex(['was_submitted']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        Schema::table('groups', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
            $table->dropIndex(['semester_number']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
            $table->dropIndex(['full_name']);
        });

        Schema::table('course_sections', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['teacher_id']);
        });

        Schema::table('grading_periods', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
            $table->dropIndex(['sequence']);
        });

        Schema::table('teacher_profiles', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
            $table->dropIndex(['department']);
        });
    }
};

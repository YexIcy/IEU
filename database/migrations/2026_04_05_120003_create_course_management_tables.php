<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code')->nullable();
            $table->string('blackboard_course_key')->nullable()->unique();
            $table->string('blackboard_course_name')->nullable();
            $table->string('status')->default('draft');
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->timestamps();

            $table->unique(['group_id', 'subject_id']);
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('group_membership_id')->nullable()->constrained()->nullOnDelete();
            $table->date('enrolled_at')->nullable();
            $table->string('enrollment_source')->default('manual');
            $table->string('status')->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['course_section_id', 'student_id']);
        });

        Schema::create('grading_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_section_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->unsignedTinyInteger('sequence')->default(1);
            $table->decimal('weight_percentage', 5, 2)->default(0);
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['course_section_id', 'slug']);
        });

        Schema::create('grading_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grading_period_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code');
            $table->decimal('weight_percentage', 5, 2)->default(0);
            $table->decimal('max_points', 8, 2)->default(100);
            $table->decimal('passing_score', 8, 2)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();

            $table->unique(['grading_period_id', 'code']);
        });

        Schema::create('grade_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grading_component_id')->constrained()->cascadeOnDelete();
            $table->decimal('score', 8, 2)->nullable();
            $table->boolean('was_submitted')->default(false);
            $table->timestamp('submitted_at')->nullable();
            $table->text('feedback')->nullable();
            $table->timestamps();

            $table->unique(['enrollment_id', 'grading_component_id']);
        });

        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grading_period_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title')->nullable();
            $table->date('session_date');
            $table->unsignedTinyInteger('week_number')->nullable();
            $table->string('day_label')->nullable();
            $table->boolean('is_counted')->default(true);
            $table->timestamps();

            $table->index(['course_section_id', 'session_date']);
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('absent');
            $table->decimal('score', 4, 2)->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['attendance_session_id', 'enrollment_id']);
        });

        Schema::create('blackboard_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grading_period_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('export_type')->default('grades');
            $table->string('file_name');
            $table->unsignedInteger('rows_exported')->default(0);
            $table->string('status')->default('generated');
            $table->timestamp('generated_at')->nullable();
            $table->json('filters')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blackboard_exports');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('attendance_sessions');
        Schema::dropIfExists('grade_entries');
        Schema::dropIfExists('grading_components');
        Schema::dropIfExists('grading_periods');
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('course_sections');
    }
};

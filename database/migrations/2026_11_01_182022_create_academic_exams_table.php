<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('academic_exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_grade_id')->constrained('academic_grades')->cascadeOnDelete();
            $table->foreignId('academic_section_id')->constrained('academic_sections')->cascadeOnDelete();
            $table->foreignId('academic_subject_id')->constrained('academic_subjects')->cascadeOnDelete();
            $table->foreignId('hr_employee_id')->constrained('hr_employees')->cascadeOnDelete();
            $table->string('title');
            $table->enum('exam_type', ['monthly', 'midterm', 'final', 'quiz', 'assignment'])->default('monthly');
            $table->decimal('max_score', 8, 2)->default(100.00);
            $table->date('exam_date');
            $table->unsignedSmallInteger('duration_minutes')->default(60);
            $table->string('academic_year')->default('2026-2027');
            $table->string('semester')->default('الفصل الأول');
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_exams');
    }
};

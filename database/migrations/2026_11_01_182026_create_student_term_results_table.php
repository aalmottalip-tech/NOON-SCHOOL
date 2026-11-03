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
        Schema::create('student_term_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->string('academic_year')->default('2026-2027');
            $table->string('semester')->default('الفصل الأول');
            $table->decimal('total_score', 10, 2);
            $table->decimal('average', 5, 2);
            $table->decimal('gpa', 3, 2);
            $table->unsignedInteger('rank_in_section')->nullable();
            $table->enum('status', ['passed', 'failed'])->default('passed');
            $table->timestamp('computed_at')->nullable();
            $table->timestamps();

            $table->unique(['student_enrollment_id', 'academic_year', 'semester']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_term_results');
    }
};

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
        Schema::create('academic_section_subject', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_section_id')->constrained('academic_sections')->cascadeOnDelete();
            $table->foreignId('academic_subject_id')->constrained('academic_subjects')->cascadeOnDelete();
            $table->foreignId('hr_employee_id')->nullable()->constrained('hr_employees')->nullOnDelete();
            $table->string('academic_year')->default('2026-2027');
            $table->timestamps();

            $table->unique(['academic_section_id', 'academic_subject_id', 'academic_year'], 'sec_subj_year_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_section_subject');
    }
};

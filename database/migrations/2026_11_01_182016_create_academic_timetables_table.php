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
        Schema::create('academic_timetables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_grade_id')->constrained('academic_grades')->cascadeOnDelete();
            $table->foreignId('academic_section_id')->constrained('academic_sections')->cascadeOnDelete();
            $table->string('name'); // e.g. "الخطة A", "الخطة B"
            $table->string('academic_year')->default('2026-2027');
            $table->string('semester')->default('الفصل الأول');
            $table->enum('status', ['draft', 'active', 'archived'])->default('draft');
            $table->boolean('is_default')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_timetables');
    }
};

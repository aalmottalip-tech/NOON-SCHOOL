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
        Schema::create('academic_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_grade_id')->constrained('academic_grades')->cascadeOnDelete();
            $table->string('name'); // e.g. "الرياضيات"
            $table->string('code')->unique(); // e.g. "MATH-101"
            $table->text('description')->nullable();
            $table->unsignedInteger('max_weekly_periods')->default(5);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_subjects');
    }
};

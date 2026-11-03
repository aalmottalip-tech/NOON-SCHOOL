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
        Schema::create('academic_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_grade_id')->constrained('academic_grades')->cascadeOnDelete();
            $table->string('name'); // e.g. "الشعبة أ"
            $table->integer('capacity')->default(30);
            $table->integer('current_enrollment')->default(0);
            $table->string('academic_year')->default('2026-2027');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['academic_grade_id', 'name', 'academic_year']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_sections');
    }
};

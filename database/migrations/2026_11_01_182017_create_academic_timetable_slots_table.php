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
        Schema::create('academic_timetable_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_timetable_id')->constrained('academic_timetables')->cascadeOnDelete();
            $table->enum('day_of_week', ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday']);
            $table->unsignedTinyInteger('period_number'); // 1, 2, 3, 4, 5, 6, 7
            $table->time('start_time');
            $table->time('end_time');
            $table->foreignId('academic_subject_id')->nullable()->constrained('academic_subjects')->nullOnDelete();
            $table->foreignId('hr_employee_id')->nullable()->constrained('hr_employees')->nullOnDelete();
            $table->foreignId('academic_section_id')->constrained('academic_sections')->cascadeOnDelete();
            $table->string('room')->nullable();
            $table->boolean('is_break')->default(false);
            $table->timestamps();

            $table->index(['academic_timetable_id', 'day_of_week', 'period_number'], 'timetable_day_period_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_timetable_slots');
    }
};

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
        Schema::create('academic_exam_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_exam_id')->constrained('academic_exams')->cascadeOnDelete();
            $table->text('question_text');
            $table->enum('question_type', ['mcq', 'true_false', 'essay', 'short_answer'])->default('mcq');
            $table->json('options')->nullable();
            $table->text('correct_answer')->nullable();
            $table->decimal('score', 6, 2)->default(1.00);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_exam_questions');
    }
};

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
        Schema::create('student_promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->cascadeOnDelete();
            $table->foreignId('from_academic_section_id')->constrained('academic_sections')->cascadeOnDelete();
            $table->foreignId('to_academic_section_id')->nullable()->constrained('academic_sections')->nullOnDelete();
            $table->string('from_academic_year');
            $table->string('to_academic_year');
            $table->enum('promotion_type', [
                'promotion',
                'repetition',
                'transfer_internal',
                'transfer_external',
                'withdrawal',
            ]);
            $table->text('reason')->nullable();
            $table->date('effective_date');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_promotions');
    }
};

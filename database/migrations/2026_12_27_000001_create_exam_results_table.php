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
        Schema::create('exam_results', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('admission_number', 50)->index();
            $table->string('student_name', 100)->nullable();
            $table->string('class_name', 50)->index();
            $table->string('subject', 100)->index();
            $table->string('exam_name', 100)->index();
            $table->decimal('marks_obtained', 8, 2);
            $table->decimal('maximum_marks', 8, 2);
            $table->decimal('percentage', 5, 2);
            $table->string('grade', 2);
            $table->string('result', 10);
            $table->date('exam_date')->index();
            $table->string('remarks', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_results');
    }
};

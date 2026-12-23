<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bài tập trực tuyến: đề (exercises), câu hỏi (exercise_questions)
     * và bài nộp của học sinh (exercise_submissions).
     */
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->onDelete('cascade');
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->string('title', 255);
            $table->text('instructions')->nullable();
            $table->date('due_date')->nullable();
            // draft: đang soạn, published: học sinh làm được, closed: hết nhận bài
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['class_id', 'status', 'due_date']);
        });

        Schema::create('exercise_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exercise_id')->constrained('exercises')->onDelete('cascade');
            $table->unsignedSmallInteger('position')->default(0);
            // multiple_choice | true_false | short_answer | essay
            $table->string('type', 20);
            $table->text('content');
            $table->json('options')->nullable();
            $table->text('correct_answer')->nullable();
            $table->text('explanation')->nullable();
            $table->decimal('points', 5, 2)->default(1);
            $table->timestamps();

            $table->index(['exercise_id', 'position']);
        });

        Schema::create('exercise_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exercise_id')->constrained('exercises')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->json('answers');
            $table->json('results');
            $table->decimal('score', 6, 2)->default(0);
            $table->decimal('max_score', 6, 2)->default(0);
            $table->unsignedSmallInteger('correct_count')->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['exercise_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exercise_submissions');
        Schema::dropIfExists('exercise_questions');
        Schema::dropIfExists('exercises');
    }
};
